<?php

namespace App\Http\Controllers;

use App\Models\SecurityQuestion;
use Illuminate\Http\Request;

class AdminSecurityQuestionController extends Controller
{
    public function index()
    {
        $questions = SecurityQuestion::orderBy('id')->get();
        return view('admin.security_questions.index', compact('questions'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'question' => 'required|string|max:191|unique:security_questions,question',
        ]);

        SecurityQuestion::create([
            'question'  => $data['question'],
            'is_active' => true,
        ]);

        return back()->with('success', 'Question added successfully.');
    }

    public function update(Request $request, SecurityQuestion $securityQuestion)
    {
        $data = $request->validate([
            'question' => 'required|string|max:191|unique:security_questions,question,' . $securityQuestion->id,
        ]);

        $securityQuestion->update(['question' => $data['question']]);

        return back()->with('success', 'Question updated.');
    }

    public function toggle(SecurityQuestion $securityQuestion)
    {
        $securityQuestion->update(['is_active' => ! $securityQuestion->is_active]);

        $status = $securityQuestion->is_active ? 'enabled' : 'disabled';
        return back()->with('success', "Question {$status}.");
    }

    public function destroy(SecurityQuestion $securityQuestion)
    {
        $securityQuestion->delete();
        return back()->with('success', 'Question deleted.');
    }
}
