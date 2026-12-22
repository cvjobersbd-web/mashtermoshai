<?php
/**
 * Categories — সব টিউশন ক্যাটাগরি (/Categories) আর একটা ক্যাটাগরির পেজ (/Categories/Details/{slug})
 */
require_once APP_ROOT . '/app/core/tutor_filters.php';

class CategoriesController extends Controller
{
    public function Index(): void
    {
        $groups = array_values(array_filter($this->db->GetCategoryGroups(true), fn($g) => $g->Categories));
        $this->view(null, $groups);
    }

    public function Details(): void
    {
        $slug = strtolower(trim((string)input_str('id', '')));
        // ব্রিটিশ কারিকুলাম / জাতীয় শিক্ষাক্রম / অনার্স কার্ড — অন্য ক্যাটাগরির মতো একই পেজ, টিউটর আসে টিউটর ফিল্টার দিয়ে
        if (($cur = tf_curriculum_find($slug)) !== null) { $this->curriculumDetails($cur); return; }
        $c = $slug !== '' ? $this->db->GetCategoryBySlug($slug) : null;
        // বন্ধ থাকা ক্যাটাগরি শুধু অ্যাডমিন দেখতে পারে (প্রিভিউ)
        if (!$c || ((!$c->IsActive || !(int)$c->GroupActive) && !is_admin())) not_found();

        $tutors = [];
        try { $tutors = category_tutors($c, $this->db->GetTutorDirectory()); } catch (Throwable $e) { error_log('[category tutors] ' . $e->getMessage()); }
        $this->view(null, $c, [
            'Texts' => category_texts($c),
            'Tutors' => array_slice($tutors, 0, 12),
            'TutorTotal' => count($tutors),
            'Related' => $this->db->GetRelatedCategories($c, 12),
        ]);
    }

    private function curriculumDetails(array $cur): void
    {
        $g = $cur['group']; $c = tf_curriculum_category($g, $cur['index']);
        $tutors = [];
        try {
            $all = $this->db->GetTutorDirectory();
            $tutors = tf_apply($all, tf_facets($this->db, $all), $c->TutorQuery + tf_blank());
        } catch (Throwable $e) { error_log('[curriculum tutors] ' . $e->getMessage()); }
        $related = [];
        foreach ($g['items'] as $i => $_) if ($i !== $cur['index']) $related[] = tf_curriculum_category($g, $i);
        $this->view('Details', $c, [
            'Texts' => category_texts($c),
            'Tutors' => array_slice($tutors, 0, 12),
            'TutorTotal' => count($tutors),
            'Related' => array_slice($related, 0, 12),
        ]);
    }
}
