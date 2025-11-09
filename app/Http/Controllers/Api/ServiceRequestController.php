<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\ServiceRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ServiceRequestController extends Controller
{
    public function index(Request $req)
    {
        $user = $req->user();
        if ($user->role === 'customer') {
            $items = ServiceRequest::where('customer_id', $user->id)->get();
        } else {
            $items = ServiceRequest::all();
        }
        return response()->json($items);
    }

    public function store(Request $req)
    {
        $data = $req->validate([
            'description' => 'nullable|string',
            'media_url' => 'nullable|string',
            'preferred_date' => 'nullable|date',
            'work_type' => 'required|in:installation,repair,maintenance'
        ]);

        $data['customer_id'] = $req->user()->id;
        $sr = ServiceRequest::create($data);
        return response()->json($sr, 201);
    }

    public function show(ServiceRequest $serviceRequest)
    {
        return response()->json($serviceRequest);
    }

    public function update(Request $req, ServiceRequest $serviceRequest)
    {
        $this->authorizeUpdate($req->user(), $serviceRequest);
        $serviceRequest->update($req->only(['description', 'media_url', 'preferred_date', 'work_type', 'status']));
        return response()->json($serviceRequest);
    }

    public function destroy(ServiceRequest $serviceRequest)
    {
        $serviceRequest->delete();
        return response()->json(['message' => 'deleted']);
    }

    protected function authorizeUpdate($user, $serviceRequest)
    {
        if ($user->id !== $serviceRequest->customer_id && !in_array($user->role, ['admin', 'superadmin'])) {
            abort(403);
        }
    }

    // extra: assign task or mark assigned
    public function assign(Request $req, $id)
    {
        $sr = ServiceRequest::findOrFail($id);
        if ($req->user()->role !== 'admin')
            return response()->json(['error' => 'forbidden'], 403);
        $sr->status = 'assigned';
        $sr->save();
        return response()->json($sr);
    }


    public function startWork(Request $req, $id)
    {
        $sr = ServiceRequest::findOrFail($id);

        if (!in_array($req->user()->role, ['admin', 'worker'])) {
            return response()->json(['error' => 'Forbidden'], 403);
        }

        if ($sr->status !== 'assigned') {
            return response()->json(['error' => 'Only assigned requests can be started'], 400);
        }

        $sr->status = 'in_progress';
        $sr->progress_notes = $req->input('progress_notes', 'Work started');
        $sr->save();

        return response()->json([
            'message' => 'Work started successfully',
            'service_request' => $sr
        ]);
    }

    public function complete(Request $req, $id)
    {
        $sr = ServiceRequest::findOrFail($id);

        if (!in_array($req->user()->role, ['admin', 'worker'])) {
            return response()->json(['error' => 'Forbidden'], 403);
        }

        if ($sr->status !== 'in_progress') {
            return response()->json(['error' => 'Only in-progress requests can be completed'], 400);
        }

        $sr->status = 'completed';
        $sr->progress_notes = $req->input('progress_notes', 'Work completed');
        $sr->save();

        return response()->json([
            'message' => 'Work completed successfully',
            'service_request' => $sr
        ]);
    }


}
