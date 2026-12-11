<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\QuizQuestion;
use App\Support\Audit;
use Illuminate\Http\Request;

/** Learning administrators write the lessons and quiz questions. The platform ships with none. */
class CourseContentController extends Controller
{
    private function need(Request $r): void
    {
        abort_unless($r->user()->hasPermission('learning.manage'), 404);
    }

    public function show(Request $r, Course $course)
    {
        $this->need($r);

        return view('admin.course-content', ['course' => $course, 'lessons' => $course->lessons()->get(), 'questions' => $course->questions()->get()]);
    }

    public function saveLesson(Request $r, Course $course, ?Lesson $lesson = null)
    {
        $this->need($r);
        abort_if($lesson && $lesson->course_id !== $course->id, 404);
        $d = $r->validate(['title' => 'required|max:190', 'body' => 'required|string|max:60000', 'position' => 'required|integer|min:1|max:500', 'minutes' => 'nullable|integer|min:1|max:600']);
        $d['is_published'] = $r->boolean('is_published');
        $lesson ??= new Lesson(['course_id' => $course->id]);
        $lesson->fill($d)->save();
        Audit::log('lesson.saved', $r->user()->id, 'course', $course->id, ['lesson' => $lesson->id, 'published' => $d['is_published']]);

        return redirect('/admin/courses/'.$course->id)->with('status', 'Lesson saved.');
    }

    public function deleteLesson(Request $r, Course $course, Lesson $lesson)
    {
        $this->need($r);
        abort_if($lesson->course_id !== $course->id, 404);
        $lesson->delete();
        Audit::log('lesson.deleted', $r->user()->id, 'course', $course->id);

        return back()->with('status', 'Lesson deleted.');
    }

    public function saveQuestion(Request $r, Course $course, ?QuizQuestion $question = null)
    {
        $this->need($r);
        abort_if($question && $question->course_id !== $course->id, 404);
        $d = $r->validate(['prompt' => 'required|string|max:2000', 'options' => 'required|string|max:4000', 'correct' => 'required|string|max:50', 'position' => 'required|integer|min:1|max:500', 'explanation' => 'nullable|string|max:2000']);
        // One option per line. Correct answers are given as line numbers, such as "2" or "1,3".
        $options = array_values(array_filter(array_map('trim', preg_split('/\R/', $d['options'])), fn ($v) => $v !== ''));
        $correct = array_values(array_unique(array_map(fn ($n) => (int) $n - 1, array_filter(preg_split('/[\s,]+/', $d['correct']), 'is_numeric'))));
        abort_if(count($options) < 2 || count($options) > 8, 422, 'Give between two and eight answer options, one per line.');
        abort_if($correct === [] || array_filter($correct, fn ($i) => $i < 0 || $i >= count($options)), 422, 'Name the correct option line number(s), for example 2 or 1,3.');
        $question ??= new QuizQuestion(['course_id' => $course->id]);
        $question->fill(['prompt' => $d['prompt'], 'options' => $options, 'correct' => $correct, 'position' => $d['position'], 'explanation' => $d['explanation'] ?? null, 'is_published' => $r->boolean('is_published')])->save();
        Audit::log('question.saved', $r->user()->id, 'course', $course->id, ['question' => $question->id]);

        return redirect('/admin/courses/'.$course->id)->with('status', 'Question saved.');
    }

    public function deleteQuestion(Request $r, Course $course, QuizQuestion $question)
    {
        $this->need($r);
        abort_if($question->course_id !== $course->id, 404);
        $question->delete();

        return back()->with('status', 'Question deleted.');
    }

    public function settings(Request $r, Course $course)
    {
        $this->need($r);
        $d = $r->validate(['passing_mark' => 'required|integer|min:1|max:100', 'max_attempts_per_day' => 'required|integer|min:1|max:20']);
        $course->update($d);
        Audit::log('course.settings', $r->user()->id, 'course', $course->id, $d);

        return back()->with('status', 'Course settings saved.');
    }
}
