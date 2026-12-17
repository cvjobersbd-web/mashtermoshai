<?php
/** /WanttoTeach — "পড়াতে চাই (Want to Teach)" পেজের নতুন লিংক। কাজ FindTutor এর মতোই (পুরনো /FindTutor এখানে চলে আসে) */
require_once __DIR__ . '/FindTutorController.php';

class WanttoTeachController extends FindTutorController
{
    /** GET /WanttoTeach */
    public function Index(): void
    {
        $GLOBALS['__route']['controller'] = 'FindTutor';   // ভিউ: views/FindTutor/FindTutor.php
        $GLOBALS['__want_to_teach'] = true;
        parent::Index();
    }
}
