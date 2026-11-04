<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

/** Schema-driven Stage 2 entity; access must always be company-scoped by the controller. */
class Stage2Record extends Model {
    protected $guarded = [];
    protected $casts = ['metadata' => 'array', 'amount' => 'decimal:2'];
    public function forResource(string $resource): static {
        $definition = config("stage2.resources.$resource");
        abort_unless($definition, 404);
        $this->setTable($definition['table']);
        return $this;
    }
}
