<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OtpPurpose;
use App\Http\Controllers\Controller;
use App\Models\WhatsAppMessage;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class WhatsAppLogController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [new Middleware('permission:logs.whatsapp')];
    }

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:60'],
            'status' => ['nullable', 'in:sent,failed'],
            'purpose' => ['nullable', 'string', 'max:32'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $messages = WhatsAppMessage::query()
            ->with('user:id,name,username')
            ->when($filters['q'] ?? null, function ($q, $term) {
                $digits = preg_replace('/\D+/', '', $term);
                $q->where(function ($q) use ($term, $digits) {
                    if ($digits !== '') {
                        $q->where('recipient', 'like', '%'.$digits.'%');
                    }
                    $q->orWhere('provider_message_id', $term)
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', '%'.addcslashes($term, '%_\\').'%')
                            ->orWhere('username', 'like', '%'.addcslashes($term, '%_\\').'%'));
                });
            })
            ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when($filters['purpose'] ?? null, fn ($q, $p) => $q->where('purpose', $p))
            ->when($filters['from'] ?? null, fn ($q, $d) => $q->where('created_at', '>=', Carbon::parse($d)->startOfDay()))
            ->when($filters['to'] ?? null, fn ($q, $d) => $q->where('created_at', '<=', Carbon::parse($d)->endOfDay()))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        $today = WhatsAppMessage::where('created_at', '>=', now()->startOfDay());

        return view('admin.logs.whatsapp', [
            'messages' => $messages,
            'filters' => $filters,
            'purposes' => collect(OtpPurpose::cases())->reject->viaEmail()
                ->mapWithKeys(fn ($p) => [$p->value => (new WhatsAppMessage(['purpose' => $p->value]))->purposeLabel()])
                ->put('account_activation', 'Account activation'),
            'stats' => [
                'today' => (clone $today)->count(),
                'sent' => (clone $today)->where('status', WhatsAppMessage::SENT)->count(),
                'failed' => (clone $today)->where('status', WhatsAppMessage::FAILED)->count(),
                'total' => WhatsAppMessage::count(),
            ],
            'driver' => config('services.whatsapp.driver'),
        ]);
    }
}
