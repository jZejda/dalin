<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\TransportRequest;
use App\Services\TransportRequestService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class TransportRequestDecisionController extends Controller
{
    public function __construct(
        private readonly TransportRequestService $transportRequestService,
    ) {
    }

    public function __invoke(Request $request, TransportRequest $transportRequest, string $decision): Response
    {
        if (! $this->isCurrentDriver($request, $transportRequest)) {
            return $this->resultView($transportRequest, 'not_driver', Response::HTTP_FORBIDDEN);
        }

        // Idempotence: opakované kliknutí na link už stav nemění.
        if (! $transportRequest->isPending()) {
            return $this->resultView($transportRequest, 'already_decided');
        }

        $result = $decision === 'approve'
            ? ($this->transportRequestService->approve($transportRequest) ? 'approved' : 'rejected_capacity')
            : ($this->transportRequestService->reject($transportRequest) ? 'rejected' : 'already_decided');

        return $this->resultView($transportRequest->refresh(), $result);
    }

    /**
     * The link from the e-mail: changes nothing, the decision is made by the button on the page.
     */
    public function confirm(Request $request, TransportRequest $transportRequest, string $decision): Response
    {
        if (! $this->isCurrentDriver($request, $transportRequest)) {
            return $this->resultView($transportRequest, 'not_driver', Response::HTTP_FORBIDDEN);
        }

        if (! $transportRequest->isPending()) {
            return $this->resultView($transportRequest, 'already_decided');
        }

        return response()->view('transport.decision-confirm', [
            'transportRequest' => $transportRequest,
            'decision' => $decision,
        ]);
    }

    /**
     * The link is valid only for the driver it was mailed to; the car may have been handed over since.
     * The parameter is covered by the signature, links issued before it existed cannot be verified.
     */
    private function isCurrentDriver(Request $request, TransportRequest $transportRequest): bool
    {
        return $request->integer('driver') === $transportRequest->transportOffer?->user_id;
    }

    private function resultView(TransportRequest $transportRequest, string $result, int $status = Response::HTTP_OK): Response
    {
        return response()->view('transport.decision-result', [
            'transportRequest' => $transportRequest,
            'result' => $result,
        ], $status);
    }
}
