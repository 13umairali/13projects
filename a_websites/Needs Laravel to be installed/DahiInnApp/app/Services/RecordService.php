<?php
// Dahiinn P3.S1 ID-0008 LOCKED R3

namespace App\Services;

use App\Models\Record;
use App\Models\User;
use App\Support\FormSpec;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Everything a register does, in one place, so the pages and the offline sync use the same code:
 * list query, save (with encryption of sensitive fields), display with masking, delete, restore, import.
 */
class RecordService
{
    public const MAX_IMPORT_ROWS = 2000;
    /** People ranked at least this high see sensitive values in clear (everybody else sees ******1234). Every view is logged. */
    public const REVEAL_MIN_RANK = 50;

    /** @var array<string,array<string,string>> id => title lists of registers, kept for this object (key: hotel|property|register) */
    private array $titles = [];

    public function __construct(private AuditService $audit)
    {
    }

    /** id => title of the records of a register that the person can see (inactive entries are left out of choices). */
    public const CHOICE_LIMIT = 500;

    /** Records of a register as a pick list: at most CHOICE_LIMIT (a long list, such as guests, is not shown whole in a drop-down). */
    public function choices(string $register, bool $onlyActive = true): array
    {
        $ctx = app(TenantContext::class);
        $key = ($ctx->accountId() ?? '-') . '|' . ($ctx->propertyId() ?? '-') . '|' . $register . '|' . ($onlyActive ? 'a' : 'all');
        if (!isset($this->titles[$key])) {
            $out = [];
            foreach (Record::query()->where('register', $register)->orderBy('title')->limit(self::CHOICE_LIMIT * 2)->get(['id', 'title', 'data']) as $r) {
                if ($onlyActive && (($r->data['active'] ?? true) === false)) {
                    continue;
                }
                $out[(string) $r->id] = (string) $r->title;
                if (count($out) >= self::CHOICE_LIMIT) {
                    break;
                }
            }
            $this->titles[$key] = $out;
        }
        return $this->titles[$key];
    }

    public function titleOf(string $register, $id): string
    {
        if ($id === null || $id === '') {
            return '';
        }
        $k = $register . '|' . $id;
        if (!isset($this->one[$k])) {
            $t = Record::query()->where('register', $register)->whereKey((string) $id)->value('title');
            $this->one[$k] = $t === null ? '(removed)' : (string) $t;
        }
        return $this->one[$k];
    }

    private array $one = [];

    public function flushCache(): void
    {
        $this->titles = [];
        $this->one = [];
    }

    public static function canReveal(?User $u): bool
    {
        return $u !== null && (int) $u->rank >= self::REVEAL_MIN_RANK;
    }

    /** Currency for money fields: the selected property, else the first property the person can see, else USD. */
    public function currency(): string
    {
        $ctx = app(TenantContext::class);
        try {
            $q = DB::table('properties')->whereNull('deleted_at');
            if ($ctx->propertyId() !== null) {
                $q->where('id', $ctx->propertyId());
            } elseif ($ctx->accountId() !== null) {
                $q->where('hotel_account_id', $ctx->accountId())->orderBy('name');
            } else {
                return 'USD';
            }
            $c = $q->value('currency_code');
            return $c ? strtoupper((string) $c) : 'USD';
        } catch (\Throwable $e) {
            return 'USD';
        }
    }

    /** Search, sort and trash filter. $f = ['q' => , 'sort' => , 'dir' => , 'trash' => ]. */
    public function query(array $reg, array $f): Builder
    {
        $q = Record::query()->where('register', $reg['key']);
        if (!empty($f['trash'])) {
            $q->onlyTrashed();
        }
        $text = mb_strtolower(trim((string) ($f['q'] ?? '')));
        if ($text !== '') {
            foreach (preg_split('/\s+/', $text) as $w) {
                $like = '%' . addcslashes($w, '%_\\') . '%';
                $q->where(function (Builder $s) use ($like) {
                    $s->where('search_text', 'like', $like)->orWhere('title', 'like', $like);
                });
            }
        }
        $dir = (($f['dir'] ?? 'asc') === 'desc') ? 'desc' : 'asc';
        $sort = (string) ($f['sort'] ?? 'title');
        $allowed = array_column(array_filter($reg['parsed'], fn ($x) => !$x['sensitive'] && !in_array($x['type'], ['file', 'textarea', 'lookup'], true)), 'name');
        if (in_array($sort, $allowed, true)) {
            $q->orderBy('data->' . $sort, $dir);
        } elseif (in_array($sort, ['created_at', 'updated_at'], true)) {
            $q->orderBy($sort, $dir);
        } else {
            $q->orderBy('title', $dir);
        }
        return $q->orderBy('id');
    }

    /** Laravel rules for a register's form. */
    public function rules(array $reg): array
    {
        $rules = FormSpec::rules($reg['parsed']);
        foreach (($reg['rules'] ?? []) as $field => $extra) {
            foreach ((array) $extra as $one) {
                $rules[$field][] = $one;                    // for example 'after_or_equal:start' on an end date (or a list of rules)
            }
        }
        return $rules;
    }

    /** Validates raw input (a form or an offline operation) and returns the clean input. Throws ValidationException. */
    public function validate(array $reg, array $input, bool $isNew, ?Record $ignore = null): array
    {
        $rules = $this->rules($reg);
        if (!$isNew) {
            // On update a sensitive field may be left blank: the stored value stays.
            foreach ($reg['parsed'] as $f) {
                if ($f['sensitive']) {
                    $rules[$f['name']][0] = 'nullable';
                }
            }
        }
        $clean = Validator::make($input, $rules)->validate();
        $this->checkUnique($reg, $clean, $ignore);
        if (!empty($reg['check'])) {
            // a register may add its own rules, for example "the room is still free on those nights"; the hook throws ValidationException
            [$class, $method] = explode('@', $reg['check']);
            app($class)->{$method}($clean, $ignore);
        }
        return $clean;
    }

    /**
     * Fields listed under "unique" in the register must differ between the records of the same property (letters in any case).
     * A chain-wide record (no property) is compared with the chain-wide ones.
     */
    private function checkUnique(array $reg, array $clean, ?Record $ignore): void
    {
        $ctx = app(TenantContext::class);
        $property = $ignore ? $ignore->property_id : $ctx->propertyId();
        if ($property === null && !empty($reg['needs_property'])) {
            $ids = $ctx->scopedPropertyIds();
            $property = count($ids) === 1 ? (string) $ids[0] : null;
        }
        foreach (($reg['unique'] ?? []) as $field) {
            $v = mb_strtolower(trim((string) ($clean[$field] ?? '')));
            if ($v === '') {
                continue;
            }
            $q = Record::query()->where('register', $reg['key']);
            $property === null ? $q->whereNull('property_id') : $q->where('property_id', $property);
            if ($ignore) {
                $q->where('id', '!=', $ignore->id);
            }
            foreach ($q->get(['id', 'data']) as $other) {
                if (mb_strtolower(trim((string) ($other->data[$field] ?? ''))) === $v) {
                    $label = collect($reg['parsed'])->firstWhere('name', $field)['label'] ?? $field;
                    throw ValidationException::withMessages([$field => 'This ' . mb_strtolower($label) . ' is already used.']);
                }
            }
        }
    }

    /** Text that says why a record may not be deleted (another register still uses it), or null. */
    public function deleteBlock(array $reg, Record $rec): ?string
    {
        foreach (($reg['used_by'] ?? []) as [$other, $field, $label]) {
            $n = Record::query()->where('register', $other)->where('data->' . $field, (string) $rec->id)->count();
            if ($n > 0) {
                return 'Cannot delete "' . $rec->title . '": ' . $n . ' ' . $label . ' still use it. Remove or change those first.';
            }
        }
        return null;
    }

    /**
     * Saves one record. $input is already validated. $files = [field => UploadedFile].
     * Plain fields are replaced by the submitted form; a blank sensitive field keeps its stored value.
     */
    public function save(array $reg, ?Record $rec, array $input, User $by, array $files = []): Record
    {
        $ctx = app(TenantContext::class);
        $currency = $this->currency();
        [$plain, $secure] = FormSpec::clean($reg['parsed'], $input, $currency);

        $isNew = $rec === null;
        $newProperty = null;
        if ($isNew && !empty($reg['needs_property']) && $ctx->propertyId() === null) {
            $ids = $ctx->scopedPropertyIds();
            if (count($ids) !== 1) {
                throw ValidationException::withMessages(['property' => 'Choose one property in the top bar first: these records belong to a single property.']);
            }
            $newProperty = (string) $ids[0];
        }
        $oldPlain = $isNew ? [] : (array) ($rec->data ?? []);
        $oldSecure = $isNew ? [] : $this->decrypt($rec);

        $data = $oldPlain;
        foreach ($reg['parsed'] as $f) {
            if (!$f['sensitive'] && $f['type'] !== 'file' && empty($f['hidden'])) {
                unset($data[$f['name']]);
            }
        }
        $data = array_merge($data, $plain);
        if (!empty($reg['prepare'])) {
            // a register may compute its own values (number, status, total) just before they are stored
            [$class, $method] = explode('@', $reg['prepare']);
            $data = app($class)->{$method}($data, $rec, $by);
        }
        $mergedSecure = array_merge($oldSecure, $secure);

        foreach ($reg['parsed'] as $f) {
            if ($f['type'] === 'file' && isset($files[$f['name']]) && $files[$f['name']] instanceof UploadedFile) {
                $file = $files[$f['name']];
                $path = $file->store('records/' . ($ctx->accountId() ?? 'platform'));
                $data['_files'][$f['name']] = ['name' => mb_substr($file->getClientOriginalName(), 0, 120), 'path' => $path];
            }
        }

        if (!empty($reg['title_template'])) {
            $title = (string) preg_replace_callback('/\{([a-z_]+)\}/', function ($m) use ($reg, $data, $currency) {
                $f = collect($reg['parsed'])->firstWhere('name', $m[1]);
                if (!$f) {
                    return '';
                }
                $v = $data[$m[1]] ?? null;
                return $f['type'] === 'lookup' ? $this->titleOf((string) $f['lookup'], $v) : FormSpec::display($f, $v, $currency);
            }, $reg['title_template']);
        } else {
            $title = FormSpec::display(['type' => 'text'], $data[$reg['title_field']] ?? ($mergedSecure[$reg['title_field']] ?? ''), $currency);
        }

        $words = [];
        foreach ($reg['parsed'] as $f) {
            if (!$f['sensitive'] && $f['type'] !== 'file' && isset($data[$f['name']]) && $data[$f['name']] !== '' && $data[$f['name']] !== false) {
                $words[] = $f['type'] === 'lookup' ? $this->titleOf((string) $f['lookup'], $data[$f['name']]) : FormSpec::display($f, $data[$f['name']], $currency);
            }
        }
        $searchText = mb_strtolower(mb_substr(implode(' ', $words), 0, 4000));

        $changed = [];
        foreach ($reg['parsed'] as $f) {
            $n = $f['name'];
            if ($f['type'] === 'file') {
                if (isset($files[$n])) {
                    $changed[] = $n;
                }
                continue;
            }
            $a = $f['sensitive'] ? ($oldSecure[$n] ?? null) : ($oldPlain[$n] ?? null);
            $b = $f['sensitive'] ? ($mergedSecure[$n] ?? null) : ($data[$n] ?? null);
            if ($a !== $b) {
                $changed[] = $n;
            }
        }

        return DB::transaction(function () use ($isNew, $rec, $reg, $data, $mergedSecure, $title, $searchText, $changed, $by, $ctx, $newProperty) {
            $attrs = [
                'title' => mb_substr($title, 0, 190),
                'data' => $data,
                'secure' => $mergedSecure ? Crypt::encryptString(json_encode($mergedSecure, JSON_UNESCAPED_UNICODE)) : null,
                'search_text' => $searchText,
            ];
            if ($isNew) {
                $rec = new Record($attrs);
                $rec->register = $reg['key'];
                if ($newProperty !== null) {
                    $rec->property_id = $newProperty;
                }
                $rec->save();
            } else {
                $rec->fill($attrs)->save();
            }
            // The log names the fields that changed, never their values.
            $this->audit->log($isNew ? 'record.created' : 'record.updated', $rec,
                ['register' => $reg['key'], 'fields' => $isNew ? array_keys($data + $mergedSecure) : $changed], $ctx->accountId(), $rec->property_id);
            return $rec;
        });
    }

    public function decrypt(?Record $rec): array
    {
        if (!$rec || empty($rec->secure)) {
            return [];
        }
        try {
            return (array) json_decode(Crypt::decryptString((string) $rec->secure), true);
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * What a record looks like to this person: field name => shown text. Sensitive fields are masked unless the person is allowed
     * to see them in clear; every clear value goes into $logRows (written by the caller with SensitiveLog::flush).
     * $only limits the fields (the list shows only the list columns).
     */
    public function present(array $reg, Record $rec, User $user, string $action, array &$logRows, ?array $only = null, ?bool $reveal = null): array
    {
        $currency = $this->currency();
        $data = (array) ($rec->data ?? []);
        $secure = $reg['has_sensitive'] ? $this->decrypt($rec) : [];
        $reveal = $reveal ?? self::canReveal($user);
        $out = [];
        $shown = [];
        foreach ($reg['parsed'] as $f) {
            if ($only !== null && !in_array($f['name'], $only, true)) {
                continue;
            }
            $n = $f['name'];
            if ($f['type'] === 'file') {
                $out[$n] = $data['_files'][$n]['name'] ?? '';
                continue;
            }
            if ($f['type'] === 'lookup') {
                $out[$n] = $this->titleOf((string) $f['lookup'], $data[$n] ?? null);
                continue;
            }
            if ($f['sensitive']) {
                $v = $secure[$n] ?? null;
                if ($v === null || $v === '') {
                    $out[$n] = '';
                } elseif ($reveal) {
                    $out[$n] = FormSpec::display($f, $v, $currency);
                    $shown[] = $n;
                } else {
                    $out[$n] = FormSpec::mask((string) $v);
                }
                continue;
            }
            $out[$n] = FormSpec::display($f, $data[$n] ?? null, $currency);
        }
        if ($shown) {
            array_push($logRows, ...SensitiveLog::rows($user, $reg['key'], (string) $rec->id, $shown, $action, $rec->property_id));
        }
        return $out;
    }

    /** Raw values for the edit form (money back in major units). Sensitive values only for people who may reveal them. */
    public function formValues(array $reg, Record $rec, User $user, array &$logRows): array
    {
        $currency = $this->currency();
        $data = (array) ($rec->data ?? []);
        $secure = $reg['has_sensitive'] ? $this->decrypt($rec) : [];
        $reveal = self::canReveal($user);
        $out = [];
        $shown = [];
        foreach ($reg['parsed'] as $f) {
            $n = $f['name'];
            if ($f['type'] === 'file') {
                continue;
            }
            $v = $f['sensitive'] ? ($reveal ? ($secure[$n] ?? null) : null) : ($data[$n] ?? null);
            if ($f['sensitive'] && $reveal && $v !== null && $v !== '') {
                $shown[] = $n;
            }
            if ($v !== null && $f['type'] === 'money') {
                $v = \App\Support\Money::fromMinor((int) $v, $currency);
            }
            $out[$n] = $v;
        }
        if ($shown) {
            array_push($logRows, ...SensitiveLog::rows($user, $reg['key'], (string) $rec->id, $shown, 'reveal', $rec->property_id));
        }
        return $out;
    }

    public function delete(array $reg, Record $rec): void
    {
        $ctx = app(TenantContext::class);
        $rec->delete();
        $this->audit->log('record.deleted', $rec, ['register' => $reg['key']], $ctx->accountId(), $rec->property_id);
    }

    public function restore(array $reg, Record $rec): void
    {
        $ctx = app(TenantContext::class);
        $rec->restore();
        $this->audit->log('record.restored', $rec, ['register' => $reg['key']], $ctx->accountId(), $rec->property_id);
    }

    /* ------------------------------------------------------------------ */
    /* Import                                                              */
    /* ------------------------------------------------------------------ */

    /** Reads an uploaded CSV (or Excel, when the Excel package is installed) into a list of rows, each a header => value map. */
    public function readUpload(UploadedFile $file): array
    {
        $ext = strtolower($file->getClientOriginalExtension());
        $grid = [];
        if (in_array($ext, ['xlsx', 'xls'], true)) {
            if (!class_exists(\PhpOffice\PhpSpreadsheet\IOFactory::class)) {
                throw new \RuntimeException('Excel files need the Excel package, which is not installed here. Save the sheet as CSV and upload that.');
            }
            $sheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($file->getRealPath())->getActiveSheet();
            $grid = $sheet->toArray(null, true, false, false);
        } else {
            $grid = self::parseCsv((string) file_get_contents($file->getRealPath()));
        }
        return self::gridToRows($grid);
    }

    /** CSV text to rows. Handles a BOM, comma or semicolon, quoted values. */
    public static function parseCsv(string $text): array
    {
        $text = preg_replace('/^\xEF\xBB\xBF/', '', $text);
        $first = strtok($text, "\n") ?: '';
        $delim = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';
        $fh = fopen('php://temp', 'r+');
        fwrite($fh, $text);
        rewind($fh);
        $grid = [];
        while (($row = fgetcsv($fh, 0, $delim, '"', '\\')) !== false) {
            if ($row === [null] || $row === []) {
                continue;
            }
            $grid[] = $row;
        }
        fclose($fh);
        return $grid;
    }

    /** First row = headings. Empty rows are dropped. */
    public static function gridToRows(array $grid): array
    {
        if (!$grid) {
            return [];
        }
        $head = array_map(fn ($h) => trim((string) $h), array_shift($grid));
        $rows = [];
        foreach ($grid as $r) {
            if (!array_filter($r, fn ($c) => trim((string) $c) !== '')) {
                continue;
            }
            $row = [];
            foreach ($head as $i => $h) {
                if ($h !== '') {
                    $row[$h] = trim((string) ($r[$i] ?? ''));
                }
            }
            $rows[] = $row;
        }
        return $rows;
    }

    /**
     * Imports rows. A row is accepted only when it passes the same validation as the form. Valid rows are saved,
     * invalid rows are listed with the row number and the reason. Returns [created, errors[]].
     */
    public function import(array $reg, array $rows, User $by): array
    {
        if (count($rows) > self::MAX_IMPORT_ROWS) {
            throw new \RuntimeException('The file has ' . count($rows) . ' rows. The limit is ' . self::MAX_IMPORT_ROWS . ' rows per file: split the file.');
        }
        $byLabel = [];
        foreach ($reg['parsed'] as $f) {
            if ($f['type'] === 'file') {
                continue;
            }
            if (!empty($f['hidden'])) {
                continue;                                // hidden fields cannot be imported
            }
            $byLabel[mb_strtolower($f['label'])] = $f['name'];
            $byLabel[mb_strtolower($f['name'])] = $f['name'];
        }

        $created = 0;
        $errors = [];
        foreach ($rows as $i => $row) {
            $line = $i + 2;                              // line 1 holds the headings
            $input = [];
            foreach ($row as $h => $v) {
                $n = $byLabel[mb_strtolower((string) $h)] ?? null;
                if ($n !== null) {
                    $input[$n] = $v;
                }
            }
            foreach ($reg['parsed'] as $f) {
                if ($f['type'] === 'lookup' && isset($input[$f['name']]) && $input[$f['name']] !== '') {
                    $wanted = mb_strtolower(trim((string) $input[$f['name']]));
                    foreach ($this->choices((string) $f['lookup']) as $id => $t) {
                        if ((string) $id === trim((string) $input[$f['name']]) || mb_strtolower($t) === $wanted) {
                            $input[$f['name']] = (string) $id;
                            break;
                        }
                    }
                }
                if ($f['type'] === 'checkbox' && $f['default'] && (!isset($input[$f['name']]) || $input[$f['name']] === '')) {
                    $input[$f['name']] = '1';
                }
                if ($f['type'] === 'checkbox' && isset($input[$f['name']])) {
                    $input[$f['name']] = in_array(mb_strtolower((string) $input[$f['name']]), ['1', 'yes', 'y', 'true', 'x', 'ja', 'si'], true) ? '1' : '0';
                }
                if ($f['type'] === 'country' && isset($input[$f['name']])) {
                    $input[$f['name']] = strtoupper((string) $input[$f['name']]);
                }
                if ($f['type'] === 'currency' && isset($input[$f['name']])) {
                    $input[$f['name']] = strtoupper((string) $input[$f['name']]);
                }
            }
            try {
                $clean = $this->validate($reg, $input, true);
                $this->save($reg, null, $clean, $by);
                $created++;
            } catch (ValidationException $e) {
                $errors[] = ['line' => $line, 'message' => implode(' ', array_map(fn ($m) => implode(' ', $m), $e->errors()))];
            } catch (\Throwable $e) {
                $errors[] = ['line' => $line, 'message' => 'Could not be saved: ' . $e->getMessage()];
            }
        }
        $ctx = app(TenantContext::class);
        $this->audit->log('record.imported', null, ['register' => $reg['key'], 'created' => $created, 'rejected' => count($errors)], $ctx->accountId(), $ctx->propertyId());
        return [$created, $errors];
    }
}
