<?php

declare(strict_types=1);

namespace App\Filament\Resources\AlgorithmRecordResource;

use App\Filament\Forms\Components\ProcessingRecordStep;
use App\Filament\Forms\Components\ProcessingRecordWizard;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

use function __;

class AlgorithmRecordResourceForm
{
    public static function stepsForm(Schema $schema): Schema
    {
        return $schema
            ->components([
                ProcessingRecordWizard::make()
                    ->schema([
                        ProcessingRecordStep::make(__('algorithm_record.step_processing_name'))
                            ->schema(AlgorithmRecordResourceFormSchemas::getProcessingName()),
                        ProcessingRecordStep::make(__('algorithm_record.step_responsible_use'))
                            ->schema(AlgorithmRecordResourceFormSchemas::getResponsibleUse()),
                        ProcessingRecordStep::make(__('algorithm_record.step_mechanics'))
                            ->schema(AlgorithmRecordResourceFormSchemas::getMechanics()),
                        ProcessingRecordStep::make(__('algorithm_record.step_meta'))
                            ->schema(AlgorithmRecordResourceFormSchemas::getMeta()),
                        ProcessingRecordStep::make(__('algorithm_record.step_impact'))
                            ->schema(AlgorithmRecordResourceFormSchemas::getImpact()),
                        ProcessingRecordStep::make(__('algorithm_record.step_validation'))
                            ->schema(AlgorithmRecordResourceFormSchemas::getValidation()),
                        ProcessingRecordStep::make(__('algorithm_record.step_attachments'))
                            ->schema(AlgorithmRecordResourceFormSchemas::getAttachments()),
                    ])
                    ->skippable()
                    ->persistStepInQueryString()
                    ->columnSpanFull(),
            ]);
    }

    public static function onePageForm(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('algorithm_record.step_processing_name'))
                    ->schema(AlgorithmRecordResourceFormSchemas::getProcessingName())
                    ->extraAttributes(['data-onepage-section' => 'step_processing_name']),
                Section::make(__('algorithm_record.step_responsible_use'))
                    ->schema(AlgorithmRecordResourceFormSchemas::getResponsibleUse())
                    ->extraAttributes(['data-onepage-section' => 'step_responsible_use']),
                Section::make(__('algorithm_record.step_mechanics'))
                    ->schema(AlgorithmRecordResourceFormSchemas::getMechanics())
                    ->extraAttributes(['data-onepage-section' => 'step_mechanics']),
                Section::make(__('algorithm_record.step_meta'))
                    ->schema(AlgorithmRecordResourceFormSchemas::getMeta())
                    ->extraAttributes(['data-onepage-section' => 'step_meta']),
                Section::make(__('algorithm_record.step_impact'))
                    ->schema(AlgorithmRecordResourceFormSchemas::getImpact())
                    ->extraAttributes(['data-onepage-section' => 'step_impact']),
                Section::make(__('algorithm_record.step_validation'))
                    ->schema(AlgorithmRecordResourceFormSchemas::getValidation())
                    ->extraAttributes(['data-onepage-section' => 'step_validation']),
                Section::make(__('algorithm_record.step_attachments'))
                    ->schema(AlgorithmRecordResourceFormSchemas::getAttachments())
                    ->extraAttributes(['data-onepage-section' => 'step_attachments']),
            ]);
    }
}
