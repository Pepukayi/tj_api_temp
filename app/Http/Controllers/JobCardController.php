<?php

namespace App\Http\Controllers;

use App\Mail\JobCardSummary;
use App\Models\DimCustomer;
use App\Models\JobCard;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class JobCardController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        Log::debug(__METHOD__.' - listing job cards');
        $perPage = min(100, max(1, $request->integer('per_page', 25)));
        $cards = JobCard::with(['customer', 'technicianUser'])
            ->latest('id')
            ->paginate($perPage);
        Log::debug(__METHOD__.' - listed job cards', ['count' => $cards->count()]);

        return response()->json($cards);
    }

    public function store(Request $request): JsonResponse
    {
        Log::debug(__METHOD__.' - creating job card', ['fields' => array_keys($request->all())]);
        $data = $this->validated($request);
        $customer = DimCustomer::findOrFail($data['customer_id']);
        if ($customer->is_active === false) {
            throw ValidationException::withMessages([
                'customer_id' => 'Choose an active customer.',
            ]);
        }

        $products = Product::query()
            ->whereIn('id', collect($data['lines'] ?? [])->pluck('product_id'))
            ->get()
            ->keyBy('id');
        foreach ($data['lines'] ?? [] as $line) {
            $product = $products->get($line['product_id']);
            if ($product && $this->isNonStock($product)) {
                throw ValidationException::withMessages([
                    'lines' => ["{$product->product_code} is not a stock item."],
                ]);
            }
        }

        $card = DB::transaction(function () use ($data, $request, $products) {
            $card = JobCard::create([
                'customer_id' => $data['customer_id'],
                'appliance' => $data['appliance'],
                'serial_number' => $data['serial_number'] ?? null,
                'technician_id' => $data['technician_id'],
                'booked_date' => $data['booked_date'],
                'priority' => $data['priority'],
                'fault' => $data['fault'],
                'status' => JobCard::OPEN,
                'created_by' => $request->user()->id,
            ]);

            foreach ($data['lines'] ?? [] as $line) {
                $product = $products->get($line['product_id']);
                $card->lines()->create([
                    'product_id' => $product->id,
                    'description' => $product->product_name,
                    'quantity' => round((float) $line['quantity'], 4),
                    'unit_price' => round((float) $line['unit_price'], 2),
                ]);
            }

            foreach ($data['labour'] ?? [] as $line) {
                $card->labour()->create([
                    'description' => $line['description'],
                    'hours' => round((float) $line['hours'], 2),
                    'rate' => round((float) $line['rate'], 2),
                ]);
            }

            $card->activity()->create(['description' => 'Job opened.']);

            return $card;
        });

        Log::debug(__METHOD__.' - created job card', ['job_card_id' => $card->id]);

        return response()->json($this->present($card), 201);
    }

    public function show(JobCard $jobCard): JsonResponse
    {
        Log::debug(__METHOD__.' - loading job card', ['job_card_id' => $jobCard->id]);

        return response()->json($this->present($jobCard));
    }

    public function updateStatus(Request $request, JobCard $jobCard): JsonResponse
    {
        Log::debug(__METHOD__.' - updating job card status', ['job_card_id' => $jobCard->id]);
        $data = $request->validate([
            'status' => ['required', 'string', Rule::in($this->statuses())],
        ]);
        $next = $data['status'];
        if ($next === $jobCard->status) {
            throw ValidationException::withMessages([
                'status' => 'The job is already at that stage.',
            ]);
        }

        $allowed = [
            JobCard::OPEN => [JobCard::IN_PROGRESS, JobCard::AWAITING_PARTS, JobCard::COMPLETED],
            JobCard::IN_PROGRESS => [JobCard::OPEN, JobCard::AWAITING_PARTS, JobCard::COMPLETED],
            JobCard::AWAITING_PARTS => [JobCard::OPEN, JobCard::IN_PROGRESS, JobCard::COMPLETED],
            JobCard::COMPLETED => [JobCard::INVOICED],
            JobCard::INVOICED => [],
        ];
        if (! in_array($next, $allowed[$jobCard->status] ?? [], true)) {
            throw ValidationException::withMessages([
                'status' => 'That stage is not available from the current status.',
            ]);
        }

        $jobCard->update(['status' => $next]);
        $jobCard->activity()->create(['description' => "Status set to {$next}."]);
        Log::debug(__METHOD__.' - updated job card status', ['job_card_id' => $jobCard->id, 'status' => $next]);

        return response()->json($this->present($jobCard));
    }

    public function email(JobCard $jobCard): JsonResponse
    {
        Log::debug(__METHOD__.' - emailing job card', ['job_card_id' => $jobCard->id]);
        $jobCard->loadMissing('customer');
        $email = trim((string) $jobCard->customer?->email);
        if ($email === '') {
            throw ValidationException::withMessages([
                'email' => 'This customer has no email address.',
            ]);
        }

        try {
            Mail::to($email)->send(new JobCardSummary($jobCard));
        } catch (\Throwable $exception) {
            Log::error(__METHOD__.' - job card email failed', [
                'job_card_id' => $jobCard->id,
                'exception' => $exception::class,
            ]);
            throw ValidationException::withMessages([
                'email' => 'The job card email could not be sent.',
            ]);
        }

        $jobCard->activity()->create(['description' => "Emailed to {$email}."]);
        Log::debug(__METHOD__.' - emailed job card', ['job_card_id' => $jobCard->id]);

        return response()->json($this->present($jobCard));
    }

    private function present(JobCard $jobCard): JobCard
    {
        return $jobCard->load([
            'customer',
            'technicianUser',
            'lines.product',
            'labour',
            'activity',
        ]);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'customer_id' => ['required', 'integer', Rule::exists(DimCustomer::class, 'id')],
            'appliance' => ['required', 'string', 'max:255'],
            'serial_number' => ['nullable', 'string', 'max:255'],
            'technician_id' => ['required', 'integer', Rule::exists(User::class, 'id')],
            'booked_date' => ['required', 'date'],
            'priority' => ['required', 'string', Rule::in(['Normal', 'High', 'Urgent'])],
            'fault' => ['required', 'string', 'max:5000'],
            'lines' => ['nullable', 'array'],
            'lines.*.product_id' => ['required', 'integer', 'distinct', Rule::exists(Product::class, 'id')],
            'lines.*.quantity' => ['required', 'numeric', 'gt:0'],
            'lines.*.unit_price' => ['required', 'numeric', 'min:0'],
            'labour' => ['nullable', 'array'],
            'labour.*.description' => ['required', 'string', 'max:255'],
            'labour.*.hours' => ['required', 'numeric', 'gt:0'],
            'labour.*.rate' => ['required', 'numeric', 'min:0'],
        ], [
            'customer_id.exists' => 'Choose a customer from the list.',
            'technician_id.exists' => 'Choose a technician from the list.',
            'priority.in' => 'Choose a priority from the list.',
            'lines.*.product_id.exists' => 'Each part needs a product from the catalogue.',
            'lines.*.product_id.distinct' => 'Each product can only appear once on a job card.',
            'lines.*.quantity.gt' => 'Enter a quantity greater than zero.',
            'lines.*.unit_price.min' => 'Enter a unit price of zero or more.',
            'labour.*.hours.gt' => 'Enter hours greater than zero.',
            'labour.*.rate.min' => 'Enter a rate of zero or more.',
        ]);
    }

    private function isNonStock(Product $product): bool
    {
        $productType = strtolower(str_replace([' ', '-', '_'], '', (string) $product->product_type));

        return str_contains($productType, 'nonstock');
    }

    private function statuses(): array
    {
        return [
            JobCard::OPEN,
            JobCard::IN_PROGRESS,
            JobCard::AWAITING_PARTS,
            JobCard::COMPLETED,
            JobCard::INVOICED,
        ];
    }
}
