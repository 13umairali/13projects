<?php
// Dahiinn P1.S4 ID-0020 LOCKED R2

namespace App\Http\Controllers;

use App\Models\DocTemplate;
use App\Services\AuditService;
use App\Services\DocumentService;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Document templates: letters with merge fields such as {{ guest_name }}. Edited per hotel; printed with the standard header. */
class TemplateController extends Controller
{
    public function __construct(private DocumentService $docs, private AuditService $audit)
    {
    }

    private function rules(?string $id): array
    {
        return [
            'tkey' => ['required', 'regex:/^[a-z0-9_]{2,60}$/'],
            'name' => ['required', 'string', 'max:120'],
            'subject' => ['nullable', 'string', 'max:190'],
            'body' => ['required', 'string', 'max:10000'],
        ];
    }

    public function index()
    {
        if (DocTemplate::query()->count() === 0) {
            $this->docs->ensureDefaults();
        }
        return view('templates.index', ['rows' => DocTemplate::query()->orderBy('name')->get(), 'fields' => DocumentService::FIELDS]);
    }

    public function create()
    {
        return view('templates.form', ['tpl' => null, 'fields' => DocumentService::FIELDS]);
    }

    private function unique(string $key, ?string $exceptId): bool
    {
        $q = DocTemplate::query()->withTrashed()->where('tkey', $key);
        if ($exceptId !== null) {
            $q->where('id', '!=', $exceptId);
        }
        return !$q->exists();
    }

    public function store(Request $request)
    {
        $d = $request->validate($this->rules(null));
        if (!$this->unique($d['tkey'], null)) {
            return back()->withInput()->withErrors(['tkey' => 'A template with this key already exists.']);
        }
        $t = DocTemplate::query()->create($d);
        $this->audit->log('template.created', $t, ['tkey' => $t->tkey], app(TenantContext::class)->accountId());
        return redirect()->route('templates.index')->with('ok', 'Template saved.');
    }

    public function edit(string $id)
    {
        return view('templates.form', ['tpl' => DocTemplate::query()->findOrFail($id), 'fields' => DocumentService::FIELDS]);
    }

    public function update(Request $request, string $id)
    {
        $t = DocTemplate::query()->findOrFail($id);
        $d = $request->validate($this->rules($id));
        if (!$this->unique($d['tkey'], $id)) {
            return back()->withInput()->withErrors(['tkey' => 'A template with this key already exists.']);
        }
        $t->fill($d)->save();
        $this->audit->log('template.updated', $t, ['tkey' => $t->tkey], app(TenantContext::class)->accountId());
        return redirect()->route('templates.index')->with('ok', 'Template saved.');
    }

    public function destroy(string $id)
    {
        $t = DocTemplate::query()->findOrFail($id);
        $t->delete();
        $this->audit->log('template.deleted', $t, ['tkey' => $t->tkey], app(TenantContext::class)->accountId());
        return redirect()->route('templates.index')->with('ok', 'Template deleted.');
    }

    /** The letter with sample values and the standard header: print it from the page. */
    public function preview(string $id)
    {
        $t = DocTemplate::query()->findOrFail($id);
        $data = $this->docs->data(Auth::user(), [
            'guest_name' => 'Sample Guest', 'check_in' => gmdate('Y-m-d'), 'check_out' => gmdate('Y-m-d', time() + 3 * 86400), 'room' => '101', 'amount' => '100.00',
        ]);
        return view('templates.letter', [
            'header' => $this->docs->header(Auth::user()),
            'subject' => DocumentService::merge((string) $t->subject, $data),
            'body' => DocumentService::merge((string) $t->body, $data),
            'tpl' => $t,
        ]);
    }
}
