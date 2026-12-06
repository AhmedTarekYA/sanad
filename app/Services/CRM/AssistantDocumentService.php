<?php

namespace App\Services\CRM;

use DOMDocument;
use DOMXPath;
use Gemini\Data\Blob;
use Gemini\Enums\MimeType;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\Process\Process;
use ZipArchive;

class AssistantDocumentService
{
    /** @param array{id: string, name: string, path: string, size: int, mime_type: string} $document */
    public function read(array $document): string|Blob
    {
        $disk = Storage::disk('local');
        $path = $document['path'];
        if (! str_starts_with($path, 'crm/ai-assistant/') || str_contains($path, '..')
            || ! $disk->exists($path) || $disk->size($path) > 10485760) {
            throw new RuntimeException('Document unavailable.');
        }
        $extension = strtolower(pathinfo($document['name'], PATHINFO_EXTENSION));
        if ($extension === 'pdf') {
            return new Blob(MimeType::APPLICATION_PDF, base64_encode($disk->get($path)));
        }
        if (in_array($extension, ['docx', 'xlsx'], true)) {
            return $this->readOfficeXml($disk->path($path), $extension);
        }
        if (! in_array($extension, ['doc', 'xls'], true)) {
            throw new RuntimeException('Unsupported document.');
        }
        $key = 'assistant-document:'.hash('sha256', $path.'|'.$disk->lastModified($path).'|'.$disk->size($path));

        return Cache::remember($key, now()->addHour(), fn (): Blob => $this->convertLegacy($disk->path($path), $extension));
    }

    private function convertLegacy(string $path, string $extension): Blob
    {
        $temporary = storage_path('app/private/assistant-convert-'.Str::uuid());
        File::makeDirectory($temporary, 0700, true);
        try {
            $input = $temporary.'/source.'.$extension;
            File::copy($path, $input);
            $process = new Process(['libreoffice', '-env:UserInstallation=file://'.$temporary.'/profile',
                '--headless', '--convert-to', 'pdf', '--outdir', $temporary, $input]);
            $process->setTimeout(15)->mustRun();
            $pdf = $temporary.'/source.pdf';
            if (! is_file($pdf) || filesize($pdf) > 10485760) {
                throw new RuntimeException('Document conversion unavailable.');
            }

            return new Blob(MimeType::APPLICATION_PDF, base64_encode(File::get($pdf)));
        } finally {
            File::deleteDirectory($temporary);
        }
    }

    private function readOfficeXml(string $path, string $extension): string
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new RuntimeException('Invalid Office document.');
        }
        if ($zip->numFiles > 1000) {
            $zip->close();
            throw new RuntimeException('Office archive has too many entries.');
        }
        $text = '';
        $sharedStrings = [];
        if ($extension === 'xlsx' && ($stat = $zip->statName('xl/sharedStrings.xml')) !== false) {
            if ($stat['size'] > 2097152) {
                $zip->close();
                throw new RuntimeException('Expanded document is too large.');
            }
            $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
            $sharedDom = new DOMDocument;
            if ($sharedXml === false || str_contains($sharedXml, '<!DOCTYPE') || ! @$sharedDom->loadXML($sharedXml, LIBXML_NONET)) {
                $zip->close();
                throw new RuntimeException('Invalid shared strings.');
            }
            foreach ($sharedDom->getElementsByTagName('si') as $item) {
                $sharedStrings[] = $item->textContent;
            }
        }
        $expanded = 0;
        try {
            for ($index = 0; $index < $zip->numFiles; $index++) {
                $entry = $zip->statIndex($index);
                $name = $entry['name'];
                $selected = $extension === 'docx'
                    ? preg_match('~^word/(document|header\d+|footer\d+)\.xml$~', $name)
                    : preg_match('~^xl/(sharedStrings|worksheets/sheet\d+)\.xml$~', $name);
                if (! $selected) {
                    continue;
                }
                $expanded += $entry['size'];
                if ($expanded > 2097152) {
                    throw new RuntimeException('Expanded document is too large.');
                }
                $xml = $zip->getFromIndex($index);
                $dom = new DOMDocument;
                if ($xml === false || str_contains($xml, '<!DOCTYPE') || ! @$dom->loadXML($xml, LIBXML_NONET)) {
                    throw new RuntimeException('Invalid document XML.');
                }
                $text .= "\n".$name."\n";
                if ($extension === 'docx') {
                    foreach ($dom->getElementsByTagName('p') as $node) {
                        $text .= $node->textContent."\n";
                    }
                } elseif ($name !== 'xl/sharedStrings.xml') {
                    $xpath = new DOMXPath($dom);
                    foreach ($dom->getElementsByTagName('row') as $row) {
                        $cells = [];
                        foreach ($xpath->query('./*[local-name()="c"]', $row) as $cell) {
                            $value = $xpath->evaluate('string(./*[local-name()="v"])', $cell);
                            $cells[] = match ($cell->getAttribute('t')) {
                                's' => $sharedStrings[(int) $value] ?? '',
                                'inlineStr' => $cell->textContent,
                                default => $value,
                            };
                        }
                        $text .= implode("\t", $cells)."\n";
                    }
                }
            }
        } finally {
            $zip->close();
        }
        if (trim($text) === '') {
            throw new RuntimeException('Document has no readable text.');
        }

        return mb_substr($text, 0, 30000);
    }
}
