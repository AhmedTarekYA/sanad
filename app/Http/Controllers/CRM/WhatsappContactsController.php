<?php

namespace App\Http\Controllers\CRM;

use App\Http\Controllers\Controller;
use App\Http\Requests\Sanad\CRM\WhatsappContactImportRequest;
use App\Http\Requests\Sanad\CRM\WhatsappContactRequest;
use App\Http\Requests\Sanad\CRM\WhatsappContactTagRequest;
use App\Services\Sanad\WhatsappContactService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class WhatsappContactsController extends Controller
{
    public function index(Request $request, WhatsappContactService $service): View|JsonResponse
    {
        $user = Auth::guard('crm')->user();

        if ($request->ajax() || $request->wantsJson()) {
            $contacts = $service->listForUser($user, [
                'search' => $request->query('search'),
                'tag_ids' => $request->query('tag_ids', []),
                'limit' => $request->query('limit', 25),
            ]);

            return jsonSuccess([
                'items' => $contacts->items(),
                'pagination' => [
                    'current_page' => $contacts->currentPage(),
                    'per_page' => $contacts->perPage(),
                    'next_page_url' => $contacts->nextPageUrl(),
                    'previous_page_url' => $contacts->previousPageUrl(),
                ],
            ]);
        }

        return view('crm.whatsapp.contacts', [
            'pageTitle' => __('whatsapp_contacts'),
        ]);
    }

    public function show(int $id, WhatsappContactService $service): JsonResponse
    {
        $user = Auth::guard('crm')->user();

        return jsonSuccess($service->detailsForUser($user, $id));
    }

    public function store(WhatsappContactRequest $request, WhatsappContactService $service): JsonResponse
    {
        $user = Auth::guard('crm')->user();

        $contact = $service->storeForUser($user, $request->validated());

        return jsonSuccess(['contact' => $contact], null, 201);
    }

    public function update(WhatsappContactRequest $request, int $id, WhatsappContactService $service): JsonResponse
    {
        $user = Auth::guard('crm')->user();

        $contact = $service->updateForUser($user, $id, $request->validated());

        return jsonSuccess(['contact' => $contact]);
    }

    public function destroy(int $id, WhatsappContactService $service): JsonResponse
    {
        $user = Auth::guard('crm')->user();

        if (! $service->deleteForUser($user, $id)) {
            abort(404);
        }

        return jsonSuccess();
    }

    public function setTags(Request $request, int $id, WhatsappContactService $service): JsonResponse
    {
        $validated = $request->validate([
            'tag_ids' => ['required', 'array'],
            'tag_ids.*' => ['integer'],
        ]);

        $user = Auth::guard('crm')->user();
        $contact = $service->findForUser($user, $id);

        abort_if($contact === null, 404);

        $contact = $service->syncTags($user, $contact, $validated['tag_ids']);

        return jsonSuccess(['contact' => $contact]);
    }

    public function import(WhatsappContactImportRequest $request, WhatsappContactService $service): JsonResponse
    {
        $user = Auth::guard('crm')->user();

        $result = $service->importForUser($user, $request->file('file')->getRealPath());

        return jsonSuccess($result, null, 201);
    }

    public function downloadTemplate(): StreamedResponse
    {
        return response()->streamDownload(function (): void {
            $spreadsheet = new Spreadsheet;
            $contactsSheet = $spreadsheet->getActiveSheet();
            $contactsSheet->setTitle('Contacts');
            $contactsSheet->fromArray(
                [
                    ['wa_id', 'name', 'email', 'source', 'note'],
                    ['966512345678', 'مثال : منصور القحطاني', '', 'فيسبوك', ''],
                ],
                null,
                'A1'
            );
            $contactsSheet->setCellValueExplicit('A2', '966512345678', DataType::TYPE_STRING);
            $contactsSheet->getStyle('A1:E1')->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
            $contactsSheet->getStyle('A1:E1')->getFill()->setFillType('solid')->getStartColor()->setARGB('FF128C7E');
            $contactsSheet->getStyle('A2:E2')->getFill()->setFillType('solid')->getStartColor()->setARGB('FFE8F5E9');
            $contactsSheet->getStyle('A1:E2')->getBorders()->getAllBorders()->setBorderStyle('thin');
            $contactsSheet->getAutoFilter()->setRange('A1:E2');
            $contactsSheet->freezePane('A2');
            $contactsSheet->getColumnDimension('A')->setWidth(22);
            $contactsSheet->getColumnDimension('B')->setWidth(28);
            $contactsSheet->getColumnDimension('C')->setWidth(32);
            $contactsSheet->getColumnDimension('D')->setWidth(24);
            $contactsSheet->getColumnDimension('E')->setWidth(36);

            $guideSheet = $spreadsheet->createSheet();
            $guideSheet->setTitle('طريقة الاستخدام');
            $guideSheet->fromArray(
                [
                    ['طريقة إضافة جهات الاتصال'],
                    ['صف العناوين جاهز في أول صف ومرتب بهذا الترتيب: wa_id, name, email, source, note. لا تكتب العناوين بنفسك ولا تغيّرها.'],
                    ['استبدل بيانات صف المثال ببيانات أول عميل، ثم أضف كل عميل جديد في صف مستقل أسفله.'],
                    ['wa_id: رقم واتساب بمفتاح الدولة، مثال سعودي: 966512345678. يمكن تركه فارغًا، لكن لا يمكن بدء محادثة بدون رقم.'],
                    ['name: اسم جهة الاتصال.'],
                    ['email و source و note: بيانات اختيارية.'],
                ],
                null,
                'A1'
            );
            $guideSheet->getStyle('A1:A6')->getAlignment()->setWrapText(true);
            $guideSheet->getColumnDimension('A')->setWidth(100);

            $spreadsheet->setActiveSheetIndex(0);
            (new Xlsx($spreadsheet))->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, 'whatsapp-contacts-template.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function export(WhatsappContactService $service): StreamedResponse
    {
        $user = Auth::guard('crm')->user();

        return response()->streamDownload(function () use ($user, $service): void {
            $spreadsheet = new Spreadsheet;
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setTitle('Contacts');

            $headers = ['wa_id', 'name', 'email', 'source', 'note', 'tags', 'created_at'];
            $sheet->fromArray([$headers], null, 'A1');

            $sheet->getStyle('A1:G1')->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
            $sheet->getStyle('A1:G1')->getFill()->setFillType('solid')->getStartColor()->setARGB('FF128C7E');
            $sheet->getStyle('A1:G1')->getBorders()->getAllBorders()->setBorderStyle('thin');
            $sheet->getAutoFilter()->setRange('A1:G1');
            $sheet->freezePane('A2');

            $sheet->getColumnDimension('A')->setWidth(22);
            $sheet->getColumnDimension('B')->setWidth(28);
            $sheet->getColumnDimension('C')->setWidth(32);
            $sheet->getColumnDimension('D')->setWidth(24);
            $sheet->getColumnDimension('E')->setWidth(36);
            $sheet->getColumnDimension('F')->setWidth(28);
            $sheet->getColumnDimension('G')->setWidth(22);

            $row = 2;
            $page = 1;
            do {
                $contacts = $service->listForUser($user, ['limit' => 500, 'page' => $page]);
                foreach ($contacts->items() as $contact) {
                    $tags = collect($contact->tags ?? [])->pluck('name')->join(', ');
                    $sheet->setCellValueExplicit('A'.$row, (string) ($contact->wa_id ?? ''), DataType::TYPE_STRING);
                    $sheet->setCellValue('B'.$row, $contact->name ?? '');
                    $sheet->setCellValue('C'.$row, $contact->email ?? '');
                    $sheet->setCellValue('D'.$row, $contact->source ?? '');
                    $sheet->setCellValue('E'.$row, $contact->note ?? '');
                    $sheet->setCellValue('F'.$row, $tags);
                    $sheet->setCellValue('G'.$row, $contact->created_at?->format('Y-m-d H:i') ?? '');
                    $row++;
                }
                $page++;
            } while ($contacts->nextPageUrl() !== null);

            (new Xlsx($spreadsheet))->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, 'whatsapp-contacts-export.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function notesIndex(int $id, Request $request, WhatsappContactService $service): JsonResponse
    {
        $user = Auth::guard('crm')->user();

        $notes = $service->contactNotesForUser($user, $id, (int) $request->query('limit', 50));

        return jsonSuccess(['items' => $notes]);
    }

    public function notesUpdate(Request $request, int $id, int $noteId, WhatsappContactService $service): JsonResponse
    {
        $validated = $request->validate([
            'note' => ['required', 'string', 'max:10000'],
        ]);

        $user = Auth::guard('crm')->user();
        $note = $service->updateContactNoteForUser($user, $id, $noteId, $validated['note']);

        return jsonSuccess(['note' => $note]);
    }

    public function notesDestroy(int $id, int $noteId, WhatsappContactService $service): JsonResponse
    {
        $user = Auth::guard('crm')->user();

        if (! $service->deleteContactNoteForUser($user, $id, $noteId)) {
            abort(404);
        }

        return jsonSuccess();
    }

    public function contactTagsIndex(WhatsappContactService $service): JsonResponse
    {
        $user = Auth::guard('crm')->user();

        return jsonSuccess(['items' => $service->contactTagsForUser($user)]);
    }

    public function contactTagsStore(WhatsappContactTagRequest $request, WhatsappContactService $service): JsonResponse
    {
        $user = Auth::guard('crm')->user();

        $tag = $service->storeTagForUser($user, $request->validated());

        return jsonSuccess(['tag' => $tag], null, 201);
    }

    public function contactTagsUpdate(WhatsappContactTagRequest $request, int $id, WhatsappContactService $service): JsonResponse
    {
        $user = Auth::guard('crm')->user();

        $tag = $service->updateTagForUser($user, $id, $request->validated());

        return jsonSuccess(['tag' => $tag]);
    }

    public function contactTagsDestroy(int $id, WhatsappContactService $service): JsonResponse
    {
        $user = Auth::guard('crm')->user();

        if (! $service->deleteTagForUser($user, $id)) {
            abort(404);
        }

        return jsonSuccess();
    }
}
