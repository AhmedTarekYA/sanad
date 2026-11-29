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
                    ['966512345678', 'اسم العميل', '', 'إضافة من ملف', ''],
                ],
                null,
                'A1'
            );
            $contactsSheet->getStyle('A1:E1')->getFont()->setBold(true);
            foreach (range('A', 'E') as $column) {
                $contactsSheet->getColumnDimension($column)->setAutoSize(true);
            }

            $guideSheet = $spreadsheet->createSheet();
            $guideSheet->setTitle('طريقة الاستخدام');
            $guideSheet->fromArray(
                [
                    ['طريقة إضافة جهات الاتصال'],
                    ['اكتب بيانات كل جهة اتصال في صف منفصل تحت عناوين الأعمدة.'],
                    ['wa_id: رقم واتساب بمفتاح الدولة، مثال سعودي: 966512345678. يمكن تركه فارغًا، لكن لا يمكن بدء محادثة بدون رقم.'],
                    ['name: اسم جهة الاتصال.'],
                    ['email و source و note: بيانات اختيارية.'],
                    ['لا تحذف أو تغيّر أسماء الأعمدة في صفحة Contacts.'],
                ],
                null,
                'A1'
            );
            $guideSheet->getStyle('A1:A6')->getAlignment()->setWrapText(true);
            $guideSheet->getColumnDimension('A')->setWidth(100);

            (new Xlsx($spreadsheet))->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, 'whatsapp-contacts-template.xlsx', [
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
