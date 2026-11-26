<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Kuitansi;
use App\Models\Nota;
use App\Models\Receipt;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DokumenController extends Controller
{
    public function index(Request $request)
    {
        $type = $request->get('type', 'invoice');
        $usahaIds = Auth::user()->usahas()->pluck('usahas.id');

        $data = match ($type) {
            'kuitansi' => Kuitansi::whereIn('usaha_id', $usahaIds)->latest()->get(),
            'nota' => Nota::whereIn('usaha_id', $usahaIds)->latest()->get(),
            'receipt' => Receipt::whereIn('usaha_id', $usahaIds)->latest()->get(),
            default => Invoice::whereIn('usaha_id', $usahaIds)->latest()->get(),
        };

        if (!in_array($type, ['kuitansi', 'nota', 'receipt', 'invoice'], true)) {
            $type = 'invoice';
        }

        return view('admin.dokumen.index', compact('data', 'type'));
    }
}
