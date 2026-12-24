<?php

namespace Modules\ReportModule\Services;

use Illuminate\Support\Str;
use Modules\BranchModule\Services\BranchService;
use Modules\SettingModule\Services\RegByEmployeeService;
use Modules\UserModule\Services\UserService;

/** Excel file name = report title + the filters used, e.g. "تقرير بالطلاب المسددين - فرع اللغات - عن طريق علي - من 2026-01-01 الى 2026-01-31.xlsx" */
class ReportFileNameService
{
    // most file systems allow 255 bytes for a name (an Arabic letter = 2 bytes)
    const MAX_BYTES = 240;

    private $branchService;
    private $regByEmployeeService;
    private $userService;

    public function __construct(BranchService $branchService, RegByEmployeeService $regByEmployeeService, UserService $userService)
    {
        $this->branchService = $branchService;
        $this->regByEmployeeService = $regByEmployeeService;
        $this->userService = $userService;
    }

    /** $filters: request keys brnch, regby, usr, dateRngFrm, dateRngTo, srch — pass only the ones the report applies */
    public function make(string $title, array $filters = []): string
    {
        $parts = array_filter([
            trim($title),
            $this->branchPart($filters['brnch'] ?? null),
            $this->regByPart($filters['regby'] ?? null),
            $this->userPart($filters['usr'] ?? null),
            $this->datePart($filters['dateRngFrm'] ?? null, $filters['dateRngTo'] ?? null),
            $this->searchPart($filters['srch'] ?? null),
        ]);

        // characters not allowed in file names
        $name = preg_replace('/[\/\\\\:*?"<>|%\x00-\x1F]+/u', '-', implode(' - ', $parts));

        return trim(mb_strcut($name, 0, self::MAX_BYTES, 'UTF-8')) . '.xlsx';
    }

    private function branchPart($id)
    {
        return $id ? $this->branchService->findOne($id)?->name : null;
    }

    private function regByPart($id)
    {
        if (!$id) {
            return null;
        }
        $name = $id == 'none' ? 'غير محدد' : $this->regByEmployeeService->findOne($id)?->name;

        return $name ? 'عن طريق ' . $name : null;
    }

    /** Users log only: 'admin' = all admins, otherwise users.id */
    private function userPart($id)
    {
        if (!$id) {
            return null;
        }
        return $id == 'admin' ? 'مدير البرنامج' : $this->userService->findAll()->firstWhere('id', $id)?->name;
    }

    private function datePart($from, $to)
    {
        $from = $this->validDate($from);
        $to = $this->validDate($to);

        return trim(($from ? 'من ' . $from : '') . ($to ? ' الى ' . $to : ''));
    }

    /** Same parsing as the report filters: a date they ignore is left out of the name */
    private function validDate($date)
    {
        $date = $date ? \DateTime::createFromFormat('Y-m-d', $date) : false;

        return $date ? $date->format('Y-m-d') : null;
    }

    private function searchPart($search)
    {
        $search = trim((string) $search);

        return $search !== '' ? 'بحث ' . Str::limit($search, 40, '') : null;
    }
}
