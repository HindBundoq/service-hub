<?php

namespace App\Http\Controllers;

use App\Services\AdminPeriod;

use App\Models\Review;
use Illuminate\Http\Request;

class AdminReviewController extends Controller
{
    


    public function index()
    {
        $reviews = AdminPeriod::apply(Review::with(['reviewer', 'reviewedUser', 'booking', 'attachment']))
            ->orderBy('is_active')
            ->latest('created_at')
            ->paginate(15);

             return view('pages.admin.admin-reviews', compact('reviews'));
    }

    


    public function create()
    {
         
    }

    


    public function store(Request $request)
    {
         
    }

    


    public function show(string $id)
    {
         
    }

    


    public function edit(string $id)
    {
         
    }

    


    public function update(Request $request, string $id)
    {
        $review = Review::findOrFail($id);

        $review->update([
            'is_active' => true,
        ]);

        return redirect()->back()->with('success', 'تم اعتماد التقييم ونشره.');
    }

    


    public function destroy(string $id)
    {
        $review = Review::findOrFail($id);
        $review->delete();

        return redirect()->back()->with('success', 'تم حذف التقييم بنجاح.');
    }
}
