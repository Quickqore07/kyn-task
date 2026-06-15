<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class TasksExport implements FromCollection, WithHeadings, WithMapping
{
    public function __construct(
        protected Collection $tasks,
    ) {}

    public function collection(): Collection
    {
        return $this->tasks;
    }

    public function headings(): array
    {
        return [
            'Task #',
            'Name',
            'Description',
            'Priority',
            'Status',
            'Task Type',
            'Assigned To',
            'Company',
            'Start Date',
            'End Date',
            'Expected End Date',
            'Created By',
            'Created At',
        ];
    }

    public function map($task): array
    {
        return [
            $task->task_number,
            $task->name,
            $task->description,
            $task->priority?->value,
            $task->status?->label(),
            $task->taskType?->name,
            $task->assignees->pluck('name')->join(', '),
            $task->company?->name,
            $task->start_date,
            $task->end_date,
            $task->expected_end_date,
            $task->creator?->name,
            $task->created_at?->format('Y-m-d H:i:s'),
        ];
    }
}
