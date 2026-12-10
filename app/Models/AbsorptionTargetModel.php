<?php

namespace App\Models;

use CodeIgniter\Model;

class AbsorptionTargetModel extends Model
{
    protected $table            = 'absorption_targets';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = ['fiscal_year_id', 'budget_type_id', 'pagu_ceiling', 'q1', 'q2', 'q3', 'q4'];
    protected $useTimestamps    = true;

    /**
     * Resolve pagu ceiling per budget type for a fiscal year.
     * Respects explicit 0 values saved in pagu_ceiling, falling back to
     * SUM(budget_details.final_ceiling) only when pagu_ceiling is NULL or absent.
     *
     * @return array<int, float>
     */
    public function resolvePaguMap(int $fyId, array $budgetTypes, BudgetDetailModel $bdModel): array
    {
        $pagus = [];
        foreach ($budgetTypes as $bt) {
            $t = $this->where([
                'fiscal_year_id' => $fyId,
                'budget_type_id' => $bt['id'],
            ])->first();

            if ($t && $t['pagu_ceiling'] !== null && $t['pagu_ceiling'] !== '') {
                $pagus[$bt['id']] = (float)$t['pagu_ceiling'];
            } else {
                $sum = $bdModel
                    ->where('fiscal_year_id', $fyId)
                    ->where('budget_type_id', $bt['id'])
                    ->selectSum('final_ceiling')
                    ->first()['final_ceiling'] ?? 0;
                $pagus[$bt['id']] = (float)$sum;
            }
        }

        return $pagus;
    }
}
