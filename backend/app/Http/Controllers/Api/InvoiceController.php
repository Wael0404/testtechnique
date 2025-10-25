<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class InvoiceController extends Controller
{
    private function getAuthenticatedUser(Request $request)
    {
        $token = $request->bearerToken();
        if (!$token) {
            return null;
        }

        try {
            $decoded = base64_decode($token);
            $parts = explode(':', $decoded);
            if (count($parts) !== 3) {
                return null;
            }

            $userId = $parts[0];
            return \App\Models\User::find($userId);
        } catch (\Exception $e) {
            return null;
        }
    }
    public function index(Request $request): JsonResponse
    {
        $user = $this->getAuthenticatedUser($request);
        if (!$user) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $invoices = Invoice::where('user_id', $user->id)->with('items')->get();
        return response()->json([
            'data' => $invoices->map(function ($invoice) {
                return [
                    'id' => $invoice->id,
                    'type' => 'invoices',
                    'attributes' => [
                        'customer_name' => $invoice->customer_name,
                        'currency' => $invoice->currency,
                        'status' => $invoice->status,
                        'issued_at' => $invoice->issued_at,
                        'due_at' => $invoice->due_at,
                        'discount_rate' => $invoice->discount_rate,
                        'subtotal' => $invoice->subtotal,
                        'discount_total' => $invoice->discount_total,
                        'total_due' => $invoice->total_due,
                        'created_at' => $invoice->created_at,
                        'updated_at' => $invoice->updated_at,
                    ],
                    'relationships' => [
                        'items' => [
                            'data' => $invoice->items->map(function ($item) {
                                return [
                                    'id' => $item->id,
                                    'type' => 'invoice-items',
                                    'attributes' => [
                                        'description' => $item->description,
                                        'quantity' => $item->quantity,
                                        'unit_price' => $item->unit_price,
                                        'total' => $item->total,
                                    ]
                                ];
                            })
                        ]
                    ]
                ];
            })
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $this->getAuthenticatedUser($request);
        if (!$user) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $validated = $request->validate([
            'customer_name' => 'required|string|max:255',
            'currency' => 'required|string|max:3',
            'due_at' => 'required|date',
            'discount_rate' => 'nullable|numeric|min:0|max:100',
            'items' => 'required|array|min:1',
            'items.*.description' => 'required|string|max:255',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit_price' => 'required|numeric|min:0',
        ]);

        $invoice = Invoice::create([
            'user_id' => $user->id,
            'customer_name' => $validated['customer_name'],
            'currency' => $validated['currency'],
            'status' => 'draft',
            'issued_at' => now(),
            'due_at' => $validated['due_at'],
            'discount_rate' => $validated['discount_rate'] ?? 0,
        ]);

        foreach ($validated['items'] as $itemData) {
            $invoice->items()->create($itemData);
        }

        $invoice->calculateTotals();
        $invoice->load('items');

        return response()->json([
            'data' => [
                'id' => $invoice->id,
                'type' => 'invoices',
                'attributes' => [
                    'customer_name' => $invoice->customer_name,
                    'currency' => $invoice->currency,
                    'status' => $invoice->status,
                    'issued_at' => $invoice->issued_at,
                    'due_at' => $invoice->due_at,
                    'discount_rate' => $invoice->discount_rate,
                    'subtotal' => $invoice->subtotal,
                    'discount_total' => $invoice->discount_total,
                    'total_due' => $invoice->total_due,
                    'created_at' => $invoice->created_at,
                    'updated_at' => $invoice->updated_at,
                ],
                'relationships' => [
                    'items' => [
                        'data' => $invoice->items->map(function ($item) {
                            return [
                                'id' => $item->id,
                                'type' => 'invoice-items',
                                'attributes' => [
                                    'description' => $item->description,
                                    'quantity' => $item->quantity,
                                    'unit_price' => $item->unit_price,
                                    'total' => $item->total,
                                ]
                            ];
                        })
                    ]
                ]
            ]
        ], 201);
    }

    public function show(Request $request, Invoice $invoice): JsonResponse
    {
        $user = $this->getAuthenticatedUser($request);
        if (!$user || $invoice->user_id !== $user->id) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $invoice->load('items');
        
        return response()->json([
            'data' => [
                'id' => $invoice->id,
                'type' => 'invoices',
                'attributes' => [
                    'customer_name' => $invoice->customer_name,
                    'currency' => $invoice->currency,
                    'status' => $invoice->status,
                    'issued_at' => $invoice->issued_at,
                    'due_at' => $invoice->due_at,
                    'discount_rate' => $invoice->discount_rate,
                    'subtotal' => $invoice->subtotal,
                    'discount_total' => $invoice->discount_total,
                    'total_due' => $invoice->total_due,
                    'created_at' => $invoice->created_at,
                    'updated_at' => $invoice->updated_at,
                ],
                'relationships' => [
                    'items' => [
                        'data' => $invoice->items->map(function ($item) {
                            return [
                                'id' => $item->id,
                                'type' => 'invoice-items',
                                'attributes' => [
                                    'description' => $item->description,
                                    'quantity' => $item->quantity,
                                    'unit_price' => $item->unit_price,
                                    'total' => $item->total,
                                ]
                            ];
                        })
                    ]
                ]
            ]
        ]);
    }

    public function update(Request $request, Invoice $invoice): JsonResponse
    {
        $user = $this->getAuthenticatedUser($request);
        if (!$user || $invoice->user_id !== $user->id) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $validated = $request->validate([
            'customer_name' => 'sometimes|string|max:255',
            'currency' => 'sometimes|string|max:3',
            'due_at' => 'sometimes|date',
            'discount_rate' => 'sometimes|numeric|min:0|max:100',
            'items' => 'sometimes|array|min:1',
            'items.*.description' => 'required_with:items|string|max:255',
            'items.*.quantity' => 'required_with:items|numeric|min:0.01',
            'items.*.unit_price' => 'required_with:items|numeric|min:0',
        ]);

        $invoice->update($validated);

        if (isset($validated['items'])) {
            $invoice->items()->delete();
            foreach ($validated['items'] as $itemData) {
                $invoice->items()->create($itemData);
            }
        }

        $invoice->calculateTotals();
        $invoice->load('items');

        return response()->json([
            'data' => [
                'id' => $invoice->id,
                'type' => 'invoices',
                'attributes' => [
                    'customer_name' => $invoice->customer_name,
                    'currency' => $invoice->currency,
                    'status' => $invoice->status,
                    'issued_at' => $invoice->issued_at,
                    'due_at' => $invoice->due_at,
                    'discount_rate' => $invoice->discount_rate,
                    'subtotal' => $invoice->subtotal,
                    'discount_total' => $invoice->discount_total,
                    'total_due' => $invoice->total_due,
                    'created_at' => $invoice->created_at,
                    'updated_at' => $invoice->updated_at,
                ],
                'relationships' => [
                    'items' => [
                        'data' => $invoice->items->map(function ($item) {
                            return [
                                'id' => $item->id,
                                'type' => 'invoice-items',
                                'attributes' => [
                                    'description' => $item->description,
                                    'quantity' => $item->quantity,
                                    'unit_price' => $item->unit_price,
                                    'total' => $item->total,
                                ]
                            ];
                        })
                    ]
                ]
            ]
        ]);
    }

    public function destroy(Request $request, Invoice $invoice): JsonResponse
    {
        $user = $this->getAuthenticatedUser($request);
        if (!$user || $invoice->user_id !== $user->id) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $invoice->delete();
        return response()->json(null, 204);
    }

    public function updateStatus(Request $request, Invoice $invoice): JsonResponse
    {
        $user = $this->getAuthenticatedUser($request);
        if (!$user || $invoice->user_id !== $user->id) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $validated = $request->validate([
            'status' => 'required|in:draft,sent,paid'
        ]);

        $invoice->update(['status' => $validated['status']]);

        return response()->json([
            'data' => [
                'id' => $invoice->id,
                'type' => 'invoices',
                'attributes' => [
                    'customer_name' => $invoice->customer_name,
                    'currency' => $invoice->currency,
                    'status' => $invoice->status,
                    'issued_at' => $invoice->issued_at,
                    'due_at' => $invoice->due_at,
                    'discount_rate' => $invoice->discount_rate,
                    'subtotal' => $invoice->subtotal,
                    'discount_total' => $invoice->discount_total,
                    'total_due' => $invoice->total_due,
                    'created_at' => $invoice->created_at,
                    'updated_at' => $invoice->updated_at,
                ]
            ]
        ]);
    }
}

