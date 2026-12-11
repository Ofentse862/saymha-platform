<?php

namespace Database\Seeders;

use App\Models\Application;
use App\Models\Course;
use App\Models\Enrolment;
use App\Models\LessonCompletion;
use App\Models\Record;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Illustrative records that let every part of the platform be evaluated. Never run in production (see saymha:demo).
 * Every record carries illustrative = Yes, which the public pages label, and every account uses the reserved .invalid domain.
 * Nothing here describes a real call, cohort, chapter, person or result.
 */
class DemonstrationSeeder extends Seeder
{
    public const DOMAIN = 'demo.saymha.invalid';

    public function run(?string $password = null): void
    {
        foreach ($this->opportunities() as $o) {
            $this->record('opportunity', $o['title'], $o['d']);
        }
        foreach ($this->cohorts() as $c) {
            $this->record('cohort', $c['title'], $c['d']);
        }
        foreach ($this->publications() as $p) {
            $this->record('publication', $p['title'], $p['d']);
        }
        foreach ([
            ['School Mental Health Advocates', ['nature' => 'Ongoing programme', 'programme_status' => 'Open for participation', 'summary' => 'Trains learners to support mental health awareness in their own schools.', 'objectives' => "Build peer-led awareness in participating schools.\n\nGive learners a structured, supervised role.", 'target_population' => 'Learners in participating schools, nominated by the school.', 'activities' => 'Training sessions, a school awareness activity and a closing reflection.', 'participation' => 'Guardian consent and school nomination.']],
            ['Inclusive Classroom Practice Campaign', ['nature' => 'Campaign', 'programme_status' => 'Ongoing', 'summary' => 'A public campaign on small classroom adjustments that help neurodivergent learners.', 'objectives' => 'Make simple, evidence-informed adjustments widely known.', 'target_population' => 'Teachers, school staff and families.', 'activities' => 'Short guides, workshops and a shared resource page.', 'participation' => 'Open to all; no registration needed.']],
            ['Learner Mental Health Summit 2025', ['nature' => 'Project', 'programme_status' => 'Completed', 'summary' => 'An illustrative record of a completed summit, kept to show how finished initiatives appear.', 'objectives' => 'Not applicable to this record.']],
        ] as [$t, $d]) {
            $this->record('programme', $t, $d);
        }
        $this->record('chapter', 'Illustrative University Chapter', ['province' => 'Western Cape', 'summary' => 'An illustrative university chapter used to show how an established chapter appears in the directory.', 'coverage' => 'One university campus and its surrounding community', 'activities' => 'Monthly awareness sessions, a peer-led reading group and volunteer induction days.']);
        $this->accounts($password ?? bin2hex(random_bytes(8)));
    }

    public static function remove(): array
    {
        $r = Record::where('data->illustrative', 'Yes')->delete();
        $u = User::where('email', 'like', '%@'.self::DOMAIN)->get();
        $n = $u->count();
        $u->each->delete();

        return ['records' => $r, 'accounts' => $n];
    }

    private function record(string $type, string $title, array $d): void
    {
        Record::updateOrCreate(['type' => $type, 'title' => $title], ['status' => 'published', 'data' => $d + ['illustrative' => 'Yes']]);
    }

    private function day(int $offset): string
    {
        return now()->addDays($offset)->toDateString();
    }

    private function opportunities(): array
    {
        $o = fn (string $title, string $cat, string $status, string $summary, array $x) => ['title' => $title, 'd' => ['category' => $cat, 'opp_status' => $status, 'summary' => $summary] + $x];

        return [
            $o('Community Awareness Volunteer', 'Volunteer opportunities', 'Open', 'Help plan and run mental health awareness sessions in schools and community venues.', [
                'apply_kind' => 'volunteer', 'eligibility_summary' => '18 and older; induction required', 'programme' => 'School Mental Health Advocates',
                'background' => "SAYMHA's school and community programmes rely on volunteers who can prepare materials, welcome participants and keep sessions on time.\n\nVolunteers work alongside programme coordinators and never act as counsellors.",
                'purpose' => 'To widen the reach of awareness sessions while keeping every session within SAYMHA safeguarding and conduct standards.',
                'responsibilities' => "Prepare session materials with a coordinator.\n\nWelcome participants and support facilitators during the session.\n\nRecord attendance and report any concern to the coordinator immediately.",
                'eligibility' => 'You must be 18 or older. No prior experience is required. You must be able to commit about four hours a fortnight for at least three months.',
                'requirements' => 'Completion of the compulsory Volunteer Induction and Organisational Practice course before starting. Additional safeguarding requirements apply to any role involving learners.',
                'process' => "Submit the volunteer application.\n\nA coordinator reviews it and may ask for more information.\n\nIf accepted, you complete the induction course and any role requirements, then you are assigned a role.",
                'faqs' => "Do I need to be a member to volunteer?\nNo. Volunteering and membership are separate and neither depends on the other.\n\nWill I be placed in a role?\nAcceptance is conditional and placement depends on the needs of programmes at the time.",
                'important_dates' => 'Applications are reviewed as they arrive.']),
            $o('Student Research Assistant', 'Research opportunities', 'Open', 'Support literature reviews and data preparation for a collaborative youth mental health study.', [
                'apply_kind' => 'volunteer', 'deadline' => $this->day(21), 'eligibility_summary' => 'Postgraduate or senior undergraduate students', 'programme' => 'Collaborative research projects',
                'background' => 'Research projects need careful, ethical assistance with searching literature and preparing anonymised material for analysis.',
                'purpose' => 'To give emerging researchers supervised experience in a collaborative research setting.',
                'responsibilities' => "Search and summarise published literature.\n\nHelp prepare anonymised data tables under supervision.\n\nKeep a record of sources and decisions.",
                'eligibility' => 'Students registered for an honours, master or doctoral degree, or senior undergraduates with a relevant research module.',
                'requirements' => 'A short statement of interest and your academic background. Work involving participants follows the SAYMHA Research Ethics Framework.',
                'process' => 'Apply through the volunteer application, choosing Research and Scholarship as your area of interest and describing your research experience.',
                'faqs' => "Is the role paid?\nThis role is volunteer research assistance and is not employment.\n\nCan I use the work for my own degree?\nOnly where a supervisor and the project lead agree in writing."]),
            $o('Youth Mental Health Fellowship, Cohort 1', 'Fellowships', 'Open', 'A six-month cohort programme for young leaders who will carry out a community mental health literacy project.', [
                'apply_kind' => 'fellowship', 'deadline' => $this->day(30), 'eligibility_summary' => 'Ages 18 to 30; South African residents', 'programme' => 'Youth Mental Health Fellowship',
                'background' => 'The fellowship brings together a small group of young people for structured learning, mentoring and a practical project.', 'purpose' => 'To develop young leaders who can design and run evidence-informed mental health literacy work in their own communities.',
                'responsibilities' => "Attend the fortnightly online sessions.\n\nComplete the assigned learning modules.\n\nDesign and deliver one community project with a mentor.",
                'eligibility' => 'Aged 18 to 30, resident in South Africa, with a connection to a school, university or community group.', 'requirements' => 'Completion of the Volunteer Induction course before the first session, and consent to the safeguarding undertakings.',
                'process' => "Apply to the cohort.\n\nApplications are assessed against the published criteria by a person.\n\nSelected applicants are notified and enrolled.", 'important_dates' => "Selection notified within three weeks of closing.",
                'faqs' => "Is there a fee?\nThe fee, if any, is stated on the cohort page before you apply.\n\nWhat happens if I cannot attend a session?\nSessions are recorded and a few absences are accepted."]),
            $o('Call for Chapters: Inclusive Classrooms in South Africa', 'Book chapter calls', 'Open', 'Chapters on practical and research-based approaches to inclusive education for neurodivergent learners.', [
                'apply_kind' => 'editorial', 'deadline' => $this->day(45), 'eligibility_summary' => 'Researchers, educators and practitioners', 'programme' => 'Editorial Office',
                'background' => 'An edited volume is planned on inclusive classroom practice. This call invites chapter proposals and full chapters.', 'purpose' => 'To gather South African evidence and practice on inclusive education in one reviewed volume.',
                'responsibilities' => 'Submit a chapter of 6,000 to 8,000 words, respond to editor and reviewer comments, and meet production deadlines.',
                'eligibility' => 'Open to academics, postgraduate students, teachers and practitioners with work to report.', 'requirements' => 'An original chapter in PDF, with ethics approval stated where participants were involved.',
                'process' => 'Submit through the Editorial Office. Chapters are reviewed by an editor and one reviewer, and authors are told the decision with comments.',
                'faqs' => "Does submission guarantee publication?\nNo. Submission starts review; acceptance is a separate decision.\n\nCan I propose a chapter before writing it?\nYes, submit a summary and say that it is a proposal."]),
            $o('Essays on Youth Mental Health Communication', 'Writing and publication calls', 'Open', 'Short essays on how mental health is talked about with and by young people.', [
                'apply_kind' => 'editorial', 'deadline' => $this->day(14), 'eligibility_summary' => 'Anyone writing in English', 'programme' => 'Editorial Office',
                'background' => 'The Editorial Office publishes essays that examine language, media and community conversation about mental health.', 'purpose' => 'To build a body of careful, readable writing that practitioners and young people can use.',
                'responsibilities' => 'Submit an essay of 1,500 to 3,500 words and respond to editorial comments.', 'eligibility' => 'Open to students, educators, practitioners and young writers.', 'requirements' => 'An original essay in PDF with a short biography.',
                'process' => 'Submit through the Editorial Office and follow its status in your account.']),
            $o('Peer Reviewer Panel', 'Editorial opportunities', 'Open', 'Join the pool of reviewers who read submissions to the Editorial Office.', [
                'apply_kind' => 'volunteer', 'eligibility_summary' => 'Postgraduate qualification or equivalent experience', 'programme' => 'Editorial Office',
                'background' => 'Review is how the Editorial Office keeps its standards. Reviewers read and comment on submissions in their field.', 'purpose' => 'To widen the range of expertise available to authors.',
                'responsibilities' => 'Review up to three submissions a year, within three weeks of each request.', 'eligibility' => 'A postgraduate qualification or equivalent professional or research experience in a relevant field.',
                'requirements' => 'A short statement of your field and review experience.', 'process' => 'Apply through the volunteer application, choosing Research and Scholarship.']),
            $o('Annual Membership', 'Membership opportunities', 'Open', 'Formal annual affiliation with the Association, separate from volunteering.', [
                'apply_kind' => 'membership', 'eligibility_summary' => 'Professionals, students and associates', 'programme' => 'Membership',
                'background' => 'Membership is an organisational affiliation. It is not professional registration or accredited continuing education.', 'purpose' => 'To give people who support the Association’s aims a formal relationship with it.',
                'responsibilities' => 'Members uphold the Code of Ethics and Conduct and keep their details current.', 'eligibility' => 'Open to professionals, students and early-career practitioners, and associates who support the Association’s aims.',
                'requirements' => 'A short application. Membership becomes active when the annual fee is paid after approval.', 'process' => "Apply.\n\nThe application is reviewed.\n\nIf approved, pay the annual fee to activate membership."]),
            $o('Learner Summit Planning Committee', 'Leadership opportunities', 'Upcoming', 'Help plan the next national learner summit.', [
                'apply_kind' => 'volunteer', 'opens' => $this->day(20), 'eligibility_summary' => 'Learners 16 and older with guardian consent, and adult volunteers', 'programme' => 'National Learner Mental Health Summit',
                'background' => 'The summit is planned each year with a committee that includes young people.', 'purpose' => 'To make sure the summit reflects what learners want to discuss.',
                'responsibilities' => 'Attend monthly planning meetings and take one planning task.', 'eligibility' => 'Adult volunteers may apply directly. Participation of learners under 18 requires guardian consent and is arranged through a school.',
                'requirements' => 'Volunteer Induction for adult volunteers.', 'process' => 'Applications open on the date shown.']),
            $o('Provincial Chapter Founders', 'Chapter opportunities', 'Open', 'Help establish the first SAYMHA chapter in a province that has none.', [
                'apply_kind' => 'enquiry', 'eligibility_summary' => 'Members and volunteers in good standing', 'programme' => 'Chapters',
                'background' => 'Chapters are approved under the Chapter Charter. Founding a chapter begins with an enquiry.', 'purpose' => 'To extend SAYMHA’s work to provinces where it has no chapter.',
                'responsibilities' => 'Gather a founding group, complete induction and safeguarding training, and submit a chapter plan.', 'eligibility' => 'Open to people who live, study or work in a province without a chapter.',
                'requirements' => 'Induction and safeguarding training for all founders.', 'process' => 'Use the enquiry form on the Partnerships page and say which province you propose.']),
            $o('Institutional Research Collaboration', 'Institutional collaboration', 'Open', 'Universities and research institutes are invited to propose joint research on youth mental health and inclusion.', [
                'apply_kind' => 'enquiry', 'eligibility_summary' => 'Universities, research institutes and professional bodies', 'programme' => 'Collaborative research projects',
                'background' => 'SAYMHA welcomes collaboration that meets ethical, data-protection and safeguarding standards.', 'purpose' => 'To combine institutional research capacity with SAYMHA’s community reach.',
                'responsibilities' => 'Share a short proposal, agree roles in writing and follow the Research Ethics Framework.', 'eligibility' => 'Registered institutions with research ethics oversight.', 'requirements' => 'A one-page proposal and the contact details of the lead researcher.',
                'process' => 'Send an enquiry through the Partnerships page.']),
            $o('Certificate Course Scholarships', 'Learning and development', 'Upcoming', 'Fee support for learners who cannot afford a certificate course.', [
                'apply_kind' => 'enquiry', 'opens' => $this->day(35), 'eligibility_summary' => 'Learners who cannot meet a course fee', 'programme' => 'Certificate courses',
                'background' => 'Some certificate courses carry a fee. Support is intended to remove that barrier.', 'purpose' => 'To make sure fees do not stop a committed learner from completing a course.', 'responsibilities' => 'Complete the course you are supported to take.',
                'eligibility' => 'Open to enrolled or prospective learners who explain their circumstances.', 'requirements' => 'A short statement. No documents are required at the enquiry stage.', 'process' => 'Opens on the date shown.']),
            $o('School Mental Health Advocates, 2026 Intake', 'Programme applications', 'Closed', 'Applications for the 2026 intake of school advocates have closed.', [
                'apply_kind' => 'enquiry', 'deadline' => $this->day(-20), 'eligibility_summary' => 'Learners in participating schools', 'programme' => 'School Mental Health Advocates',
                'background' => 'The programme trains learners to support awareness in their own schools.', 'purpose' => 'To build peer-led awareness within schools.', 'responsibilities' => 'Attend training and run one awareness activity.', 'eligibility' => 'Learners nominated by a participating school.', 'requirements' => 'Guardian consent.', 'process' => 'Closed. The next intake will be published here.']),
            $o('Writers’ Cohort 2025', 'Cohort applications', 'Archived', 'An earlier writing cohort kept as a record.', [
                'apply_kind' => 'enquiry', 'deadline' => $this->day(-300), 'eligibility_summary' => 'Closed and archived', 'programme' => 'Editorial Office',
                'background' => 'This illustrative record shows how an archived call is kept for reference.', 'purpose' => 'To demonstrate archived state.', 'responsibilities' => 'Not applicable.', 'eligibility' => 'Not applicable.', 'requirements' => 'Not applicable.', 'process' => 'Archived calls do not accept applications.']),
        ];
    }

    private function cohorts(): array
    {
        return [
            ['title' => 'Youth Mental Health Fellowship, Cohort 1', 'd' => ['cohort_status' => 'Applications open', 'programme' => 'Youth Mental Health Fellowship', 'deadline' => $this->day(30), 'starts' => $this->day(60), 'ends' => $this->day(240), 'places' => '25',
                'summary' => 'A six-month programme for young leaders who learn together, are mentored, and deliver a community mental health literacy project.',
                'objectives' => "Build knowledge of youth mental health and inclusive practice.\nDevelop facilitation and project skills.\nDeliver one community project with a mentor.\nContribute a short reflective piece to the Editorial Office.",
                'eligibility' => "Aged 18 to 30 and resident in South Africa.\nConnected to a school, university or community group.\nAble to attend the published schedule.",
                'selection' => "Applications are read by two people against the published criteria. Applicants may be asked for more information. Decisions are communicated through your account.",
                'schedule' => "Month 1: induction and orientation\nMonths 2 to 3: core learning modules\nMonths 3 to 5: project design and delivery with a mentor\nMonth 6: reflection, presentation and completion",
                'activities' => "Fortnightly online sessions.\nTwo written assignments.\nOne community project.\nA closing presentation.", 'materials' => 'Course readings and a study guide are released to enrolled fellows on the cohort page of their account.',
                'completion' => 'Fellows complete when they have attended the required sessions, submitted both assignments and presented their project. Completion is recorded in their account.']],
            ['title' => 'Inclusive Education Practitioners, Cohort 2', 'd' => ['cohort_status' => 'Upcoming', 'programme' => 'Neurodivergence and Inclusive Education', 'starts' => $this->day(120), 'places' => '30',
                'summary' => 'A part-time cohort for teachers and school staff who wish to strengthen inclusive practice in their classrooms.',
                'objectives' => "Understand neurodivergence in learning settings.\nPlan and test small classroom adjustments.\nShare what worked with colleagues.",
                'eligibility' => "Teachers and school support staff.\nSupport from a school leader to attempt classroom adjustments.", 'selection' => 'Applications open on the date announced and are assessed against the published criteria.',
                'schedule' => "Monthly half-day online workshops over five months.\nA classroom action task between workshops.", 'activities' => "Workshops.\nAction tasks.\nPeer discussion.", 'materials' => 'Course readings and templates.', 'completion' => 'Attendance at four of five workshops and submission of the action task report.']],
            ['title' => 'Research Writers Cohort 2025', 'd' => ['cohort_status' => 'Completed', 'programme' => 'Editorial Office', 'starts' => $this->day(-300), 'ends' => $this->day(-120), 'places' => '12',
                'summary' => 'A completed illustrative cohort showing how a finished programme is kept on record.', 'objectives' => 'Not applicable to this record.', 'eligibility' => 'Closed.', 'selection' => 'Closed.', 'schedule' => 'Completed.', 'activities' => 'Completed.', 'materials' => 'Archived.', 'completion' => 'Completion is recorded for each participant in their account.']],
        ];
    }

    private function publications(): array
    {
        return [
            ['title' => 'Inclusive Classrooms in South Africa (edited volume)', 'd' => ['pub_kind' => 'Edited volume', 'pub_status' => 'Call for contributions open', 'deadline' => $this->day(45),
                'summary' => 'A planned edited volume on practical and research-based approaches to inclusive education. It has not been published.',
                'theme' => 'How South African classrooms can include neurodivergent learners, and what evidence supports the approaches in use.',
                'call' => "Chapter proposals and full chapters are invited from researchers, teachers and practitioners.\n\nProposals of 300 words are accepted until the deadline, and full chapters follow acceptance.",
                'requirements' => 'Chapters of 6,000 to 8,000 words, with references and a 150-word abstract. Ethics approval is stated where participants were involved.',
                'guidelines' => 'Write for an informed reader who is not a specialist. Do not include information that could identify a child.',
                'process' => 'Each chapter is read by an editor and one reviewer. Authors receive comments and a decision. Accepted chapters go to copy editing and production.',
                'updates' => 'The call opened this month. Updates will appear here as the volume moves through review.']],
            ['title' => 'SAYMHA Research Brief Series', 'd' => ['pub_kind' => 'Research brief series', 'pub_status' => 'Planned',
                'summary' => 'A planned series of short briefs that turn research into plain language for schools and communities.', 'theme' => 'Evidence in plain language.',
                'guidelines' => 'Briefs are four pages, written by researchers with an editor. Details will be published before the first call.', 'process' => 'Commissioned and reviewed by the Editorial Office.']],
            ['title' => 'Working Paper Series', 'd' => ['pub_kind' => 'Working paper series', 'pub_status' => 'In editorial review',
                'summary' => 'An illustrative record showing a working paper series at the review stage.', 'theme' => 'Early research findings shared for comment.', 'process' => 'Papers are reviewed for fit and standards before release as working papers.',
                'updates' => 'No paper has been released.']],
        ];
    }

    private function accounts(string $password): void
    {
        $mk = function (string $slug, string $name) use ($password) {
            $u = User::firstOrNew(['email' => $slug.'@'.self::DOMAIN]);
            $u->forceFill(['name' => $name, 'password' => Hash::make($password), 'email_verified_at' => now()])->save();

            return $u;
        };
        $learner = $mk('learner', 'Demonstration Learner');
        $writer = $mk('writer', 'Demonstration Writer');

        $course = Course::where('slug', 'course-2')->first();
        if ($course) {
            $en = Enrolment::firstOrCreate(['user_id' => $learner->id, 'course_id' => $course->id], ['status' => 'active']);
            $lessons = $course->lessons()->where('is_published', true)->get();
            foreach ($lessons->take((int) ceil($lessons->count() / 3)) as $l) {
                LessonCompletion::firstOrCreate(['enrolment_id' => $en->id, 'lesson_id' => $l->id], ['completed_at' => now()->subDays(2)]);
            }
            $en->update(['progress' => $lessons->count() ? (int) round(100 * min($lessons->count(), (int) ceil($lessons->count() / 3)) / $lessons->count()) : 0]);
        }
        $opp = Record::where('type', 'opportunity')->where('title', 'Youth Mental Health Fellowship, Cohort 1')->first();
        $call = Record::where('type', 'opportunity')->where('title', 'Essays on Youth Mental Health Communication')->first();
        $this->application($learner, 'fellowship', 'info_required', ['for' => $opp?->id, 'phone' => '0000000000', 'province' => 'Gauteng', 'city' => 'Illustrative city', 'occupation' => 'Student', 'institution' => 'Illustrative institution', 'motivation' => 'Illustrative motivation for demonstration.', 'contribution' => 'Illustrative contribution.', 'schedule' => 'Yes, in full'], 'Please say which community group you are connected to.');
        $this->application($writer, 'editorial', 'under_review', ['for' => $call?->id, 'category' => 'Essay', 'title' => 'Illustrative essay title', 'summary' => 'An illustrative summary used to demonstrate editorial tracking.', 'bio' => 'Illustrative biography.'], null);
    }

    private function application(User $u, string $kind, string $status, array $data, ?string $note): void
    {
        $a = Application::firstOrNew(['user_id' => $u->id, 'kind' => $kind]);
        if ($a->exists) {
            return;
        }
        $a->fill(['status' => $status, 'data' => array_filter($data), 'category' => $data['category'] ?? null]);
        $a->submitted_at = now()->subDays(5);
        $a->save();
        $a->reference = 'SAY-'.strtoupper($kind[0]).'-'.now()->format('Y').'-'.str_pad((string) $a->id, 5, '0', STR_PAD_LEFT);
        $a->decision_note = $status === 'info_required' ? $note : null;
        $a->save();
        $a->log('submitted', $u->id);
        $a->log($status, null, $note);
    }
}
