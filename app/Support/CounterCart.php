<?php

namespace App\Support;

use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * The sale being rung up at the counter, kept in the session.
 * items: student id => list of [item, amount]. Students in the list but with
 * no items yet are siblings that were added and can still be given items.
 */
final class CounterCart
{
    private const KEY = 'counter.cart';

    /** @param array<int, list<array{item: string, amount: int}>> $items */
    private function __construct(public array $items = [], public ?int $activeId = null) {}

    public static function fromSession(Request $request): self
    {
        $data = $request->session()->get(self::KEY, []);

        return new self($data['items'] ?? [], $data['active'] ?? null);
    }

    public function save(Request $request): self
    {
        $request->session()->put(self::KEY, ['items' => $this->items, 'active' => $this->activeId]);

        return $this;
    }

    public function reset(): self
    {
        $this->items = [];
        $this->activeId = null;

        return $this;
    }

    public function select(int $studentId): self
    {
        $this->items[$studentId] ??= [];
        $this->activeId = $studentId;

        return $this;
    }

    public function add(string $item, int $amount): self
    {
        $this->items[$this->activeId][] = ['item' => $item, 'amount' => $amount];

        return $this;
    }

    public function remove(int $studentId, int $index): self
    {
        if (isset($this->items[$studentId][$index])) {
            array_splice($this->items[$studentId], $index, 1);
        }

        return $this;
    }

    public function subtotal(int $studentId): int
    {
        return (int) array_sum(array_column($this->items[$studentId] ?? [], 'amount'));
    }

    public function total(): int
    {
        return (int) array_sum(array_map(fn ($id) => $this->subtotal($id), array_keys($this->items)));
    }

    /** Only students with at least one item. */
    public function lines(): array
    {
        return array_filter($this->items);
    }

    public function childCount(): int
    {
        return count($this->lines());
    }

    /** @return Collection<int, Student> in the order they were added */
    public function students(): Collection
    {
        if ($this->items === []) {
            return collect();
        }

        $students = Student::with('family')->whereKey(array_keys($this->items))->get()->keyBy('id');

        return collect(array_keys($this->items))->map(fn ($id) => $students->get($id))->filter()->values();
    }
}
