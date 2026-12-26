<?php

namespace App\Filament\Resources\Competitions\Schemas;

use App\Models\Competition;
use Carbon\Carbon;
use Closure;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class CompetitionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columnSpanFull()
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->placeholder('Краевые соревнования')
                            ->label('Название')
                            ->required()
                            ->maxLength(50),

                        Textarea::make('description')
                            ->maxLength(100)
                            ->rows(1)
                            ->cols(10)
                            ->autosize(true)
                            ->placeholder('Описание соревнований')
                            ->label('Описание'),

                        FileUpload::make('image_path')
                            ->fetchFileInformation(false)
                            ->label('Изображение')
                            ->disk('public')
                            ->image()
                            ->required()
                            ->dehydrated(fn (?string $state, ?Competition $record): bool => $state !== $record?->image_path)
                            ->maxSize(1024),

                        FileUpload::make('file_path')
                            ->label('Эксель')
                            ->disk('public')
                            ->acceptedFileTypes([
                                'application/vnd.ms-excel',
                                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                            ])
                            ->maxSize(1024)
                            ->dehydrated(fn (?string $state, ?Competition $record): bool => $state !== $record?->file_path)
                            ->required(),

                        FileUpload::make('team_file_path')
                            ->label('Для командных')
                            ->disk('public')
                            ->acceptedFileTypes([
                                'application/vnd.ms-excel',
                                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                            ])
                            ->maxSize(1024)
                            ->dehydrated(fn (?string $state, ?Competition $record): bool => $state !== $record?->team_file_path),

                        DateTimePicker::make('start_at')
                            ->label('Начало соревнований')
                            ->required()
                            ->timezone('Europe/Moscow')
                            ->disabledOn('edit')
                            ->dehydrated(fn (string $operation): bool => $operation === 'create')
                            ->minDate(fn (string $operation) => $operation === 'create' ? now()->startOfDay() : null)
                            ->rules([
                                fn (Get $get, string $operation): Closure => function (string $attribute, $value, Closure $fail) use ($get, $operation) {
                                    $hasOverlap = Competition::query()
                                        ->where('start_at', '<=', $get('end_at'))
                                        ->where('end_at', '>=', $get('start_at'))
                                        ->exists();

                                    if ($hasOverlap) {
                                        $fail('Даты проведения соревнований не могут пересекаться');
                                    }
                                },
                            ], fn (string $operation): bool => $operation === 'create')
                            ->before(fn (string $operation) => $operation === 'create' ? 'end_at' : null),

                        DateTimePicker::make('end_at')
                            ->label('Конец соревнований')
                            ->required()
                            ->timezone('Europe/Moscow')
                            ->disabledOn('edit')
                            ->dehydrated(fn (string $operation): bool => $operation === 'create')
                            ->minDate(function (Get $get, string $operation): ?Carbon {
                                $start = $get('start_at');

                                return $start && $operation === 'create' ? Carbon::parse($start)->addHour() : null;
                            })
                            ->after(fn (string $operation) => $operation === 'create' ? 'start_at': null),
                    ]),
            ]);
    }
}
