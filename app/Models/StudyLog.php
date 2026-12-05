<?php
declare(strict_types=1);
namespace App\Models;

/** Study Nest — ثبت فعالیت (sn_study_logs): study | test | descriptive | class | mobile */
final class StudyLog extends Model
{
    protected static string $table = 'study_logs';
    public const TYPES = ['study' => 'مطالعه', 'test' => 'تست', 'descriptive' => 'سوال تشریحی', 'class' => 'کلاس', 'mobile' => 'مطالعه با موبایل'];
}
