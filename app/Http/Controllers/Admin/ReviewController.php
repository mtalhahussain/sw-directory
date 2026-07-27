<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CompanyReview;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReviewController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->input('filter', 'pending');

        $reviews = CompanyReview::with('company')
            ->when($filter === 'approved', fn ($q) => $q->where('is_approved', true))
            ->when($filter === 'pending', fn ($q) => $q->where('is_approved', false))
            ->latest()
            ->paginate(30)
            ->withQueryString();

        return view('admin.reviews.index', compact('reviews', 'filter'));
    }

    public function approve(CompanyReview $review): RedirectResponse
    {
        $review->update(['is_approved' => true]);

        return back()->with('success', __('admin.review_approved'));
    }

    public function destroy(CompanyReview $review): RedirectResponse
    {
        $review->delete();

        return back()->with('success', __('admin.review_deleted'));
    }
}
