<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Services\CompanyService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class CompanyController extends Controller
{
    protected $companyService;

    public function __construct(CompanyService $companyService)
    {
        $this->companyService = $companyService;
    }

    public function index(): JsonResponse
    {
        $companies = Company::with([
            'users' => function ($query) {
                $query->select('id', 'company_id', 'name', 'email', 'status');
            }
        ])->paginate(15);

        return response()->json($companies);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:supplier,dealer,customer',
            'tax_number' => 'nullable|string|max:50|unique:companies',
            'email' => 'nullable|email',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'admin_user.name' => 'required|string|max:255',
            'admin_user.email' => 'required|email|unique:users,email',
            'admin_user.password' => 'nullable|string|min:8'
        ]);

        $company = $this->companyService->createCompany($request->all());

        return response()->json([
            'message' => 'Company created successfully',
            'company' => $company->load('users')
        ], 201);
    }

    public function show(Company $company): JsonResponse
    {
        $company->load(['users', 'products', 'orders']);
        $stats = $this->companyService->getCompanyStats($company);

        return response()->json([
            'company' => $company,
            'stats' => $stats
        ]);
    }

    public function update(Request $request, Company $company): JsonResponse
    {
        $request->validate([
            'name' => 'sometimes|string|max:255',
            'type' => 'sometimes|in:supplier,dealer,customer',
            'tax_number' => 'sometimes|nullable|string|max:50|unique:companies,tax_number,' . $company->id,
            'email' => 'sometimes|nullable|email',
            'phone' => 'sometimes|nullable|string|max:20',
            'address' => 'sometimes|nullable|string',
            'status' => 'sometimes|in:active,inactive,suspended'
        ]);

        $company->update($request->only([
            'name',
            'type',
            'tax_number',
            'email',
            'phone',
            'address'
        ]));

        if ($request->has('status')) {
            $this->companyService->updateCompanyStatus($company, $request->status);
        }

        return response()->json([
            'message' => 'Company updated successfully',
            'company' => $company->fresh()
        ]);
    }

    public function destroy(Company $company): JsonResponse
    {
        $company->delete();

        return response()->json([
            'message' => 'Company deleted successfully'
        ]);
    }
}