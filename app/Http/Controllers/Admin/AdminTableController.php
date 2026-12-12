<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CafeTable;
use App\Services\QrCodeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminTableController extends Controller
{
    public function index(): View
    {
        $tables = CafeTable::withCount('orders')->orderBy('table_number')->get();
        return view('admin.tables.index', compact('tables'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'table_number' => ['required', 'string', 'max:20', 'unique:tables,table_number'],
            'label' => ['required', 'string', 'max:100'],
            'status' => ['required', 'in:active,inactive'],
        ]);

        $token = 'tbl-' . Str::lower(Str::random(16));

        $table = CafeTable::create([
            'table_number' => $validated['table_number'],
            'label' => $validated['label'],
            'qr_code_token' => $token,
            'status' => $validated['status'],
        ]);

        AuditLog::record(
            actionType: 'table_created',
            summary: "Admin " . Auth::user()->name . " menambahkan meja baru: {$table->table_number} ({$table->label})",
            referenceType: 'Table',
            referenceId: $table->id,
            userId: Auth::id()
        );

        return back()->with('success', "Meja {$table->table_number} berhasil ditambahkan.");
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $table = CafeTable::findOrFail($id);

        $validated = $request->validate([
            'table_number' => ['required', 'string', 'max:20', 'unique:tables,table_number,' . $table->id],
            'label' => ['required', 'string', 'max:100'],
            'status' => ['required', 'in:active,inactive'],
        ]);

        $table->update($validated);

        AuditLog::record(
            actionType: 'table_updated',
            summary: "Admin " . Auth::user()->name . " memperbarui meja: {$table->table_number}",
            referenceType: 'Table',
            referenceId: $table->id,
            userId: Auth::id()
        );

        return back()->with('success', "Data Meja {$table->table_number} berhasil diperbarui.");
    }

    /**
     * Regenerate QR code token for a table
     */
    public function regenerateQr(int $id): RedirectResponse
    {
        $table = CafeTable::findOrFail($id);
        $oldToken = $table->qr_code_token;
        $newToken = 'tbl-' . Str::lower(Str::random(16));

        $table->update(['qr_code_token' => $newToken]);

        AuditLog::record(
            actionType: 'table_qr_regenerated',
            summary: "Admin " . Auth::user()->name . " meregenerasi token QR Meja {$table->table_number}",
            referenceType: 'Table',
            referenceId: $table->id,
            userId: Auth::id()
        );

        return back()->with('success', "QR code Meja {$table->table_number} berhasil diperbarui.");
    }

    /**
     * Printable QR card view
     */
    public function printQr(int $id): View
    {
        $table = CafeTable::findOrFail($id);
        $orderUrl = route('customer.menu', ['meja' => $table->qr_code_token]);
        $qrDataUri = QrCodeService::generateDataUri($orderUrl);

        return view('admin.tables.print-qr', compact('table', 'orderUrl', 'qrDataUri'));
    }

    /**
     * Download QR code as SVG
     */
    public function downloadQr(int $id): Response
    {
        $table = CafeTable::findOrFail($id);
        $orderUrl = route('customer.menu', ['meja' => $table->qr_code_token]);
        $svg = QrCodeService::generateSvg($orderUrl);

        $filename = "QR-Meja-{$table->table_number}.svg";

        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    public function destroy(int $id): RedirectResponse
    {
        $table = CafeTable::withCount('orders')->findOrFail($id);

        if ($table->orders_count > 0) {
            $table->update(['status' => 'inactive']);
            return back()->with('info', "Meja {$table->table_number} memiliki riwayat pesanan, status dinonaktifkan (inactive).");
        }

        $table->delete();
        return back()->with('success', 'Meja berhasil dihapus.');
    }
}
