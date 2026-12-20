<?php

declare(strict_types=1);

namespace App\Filament\Resources\AvgProcessorProcessingRecordResource;

use App\Filament\Forms\Components\ProcessingRecordStep;
use App\Filament\Forms\Components\ProcessingRecordWizard;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

use function __;

class AvgProcessorProcessingRecordResourceForm
{
    public static function stepsForm(Schema $schema): Schema
    {
        return $schema
            ->components([
                ProcessingRecordWizard::make()
                    ->schema([
                        ProcessingRecordStep::make(__('avg_processor_processing_record.step_processing_name'))
                            ->schema(AvgProcessorProcessingRecordResourceFormSchemas::getProcessingName()),
                        ProcessingRecordStep::make(__('avg_processor_processing_record.step_responsible'))
                            ->schema(AvgProcessorProcessingRecordResourceFormSchemas::getResponsible()),
                        ProcessingRecordStep::make(__('avg_processor_processing_record.step_processor'))
                            ->schema(AvgProcessorProcessingRecordResourceFormSchemas::getProcessors()),
                        ProcessingRecordStep::make(__('avg_processor_processing_record.step_receiver'))
                            ->schema(AvgProcessorProcessingRecordResourceFormSchemas::getReceiver()),
                        ProcessingRecordStep::make(__('avg_processor_processing_record.step_processing_goal'))
                            ->schema(AvgProcessorProcessingRecordResourceFormSchemas::getProcessingGoal()),
                        ProcessingRecordStep::make(__('avg_processor_processing_record.step_involved_data'))
                            ->schema(AvgProcessorProcessingRecordResourceFormSchemas::getInvolvedData()),
                        ProcessingRecordStep::make(__('avg_processor_processing_record.step_decision_making'))
                            ->schema(AvgProcessorProcessingRecordResourceFormSchemas::getDecisionMaking()),
                        ProcessingRecordStep::make(__('avg_processor_processing_record.step_system'))
                            ->schema(AvgProcessorProcessingRecordResourceFormSchemas::getSystem()),
                        ProcessingRecordStep::make(__('avg_processor_processing_record.step_security'))
                            ->schema(AvgProcessorProcessingRecordResourceFormSchemas::getSecurity()),
                        ProcessingRecordStep::make(__('avg_processor_processing_record.step_passthrough'))
                            ->schema(AvgProcessorProcessingRecordResourceFormSchemas::getPassthrough()),
                        ProcessingRecordStep::make(__('avg_processor_processing_record.step_geb_pia'))
                            ->schema(AvgProcessorProcessingRecordResourceFormSchemas::getGebPia()),
                        ProcessingRecordStep::make(__('avg_processor_processing_record.step_contact_person'))
                            ->schema(AvgProcessorProcessingRecordResourceFormSchemas::getContactPerson()),
                        ProcessingRecordStep::make(__('avg_processor_processing_record.step_attachments'))
                            ->schema(AvgProcessorProcessingRecordResourceFormSchemas::getAttachments()),
                        ProcessingRecordStep::make(__('avg_processor_processing_record.step_remarks'))
                            ->schema(AvgProcessorProcessingRecordResourceFormSchemas::getRemarks()),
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
                Section::make(__('avg_processor_processing_record.step_processing_name'))
                    ->schema(AvgProcessorProcessingRecordResourceFormSchemas::getProcessingName())
                    ->extraAttributes(['data-onepage-section' => 'step_processing_name']),
                Section::make(__('avg_processor_processing_record.step_responsible'))
                    ->schema(AvgProcessorProcessingRecordResourceFormSchemas::getResponsible())
                    ->extraAttributes(['data-onepage-section' => 'step_responsible']),
                Section::make(__('avg_processor_processing_record.step_processor'))
                    ->schema(AvgProcessorProcessingRecordResourceFormSchemas::getProcessors())
                    ->extraAttributes(['data-onepage-section' => 'step_processor']),
                Section::make(__('avg_processor_processing_record.step_receiver'))
                    ->schema(AvgProcessorProcessingRecordResourceFormSchemas::getReceiver())
                    ->extraAttributes(['data-onepage-section' => 'step_receiver']),
                Section::make(__('avg_processor_processing_record.step_processing_goal'))
                    ->schema(AvgProcessorProcessingRecordResourceFormSchemas::getProcessingGoal())
                    ->extraAttributes(['data-onepage-section' => 'step_processing_goal']),
                Section::make(__('avg_processor_processing_record.step_involved_data'))
                    ->schema(AvgProcessorProcessingRecordResourceFormSchemas::getInvolvedData())
                    ->extraAttributes(['data-onepage-section' => 'step_involved_data']),
                Section::make(__('avg_processor_processing_record.step_decision_making'))
                    ->schema(AvgProcessorProcessingRecordResourceFormSchemas::getDecisionMaking())
                    ->extraAttributes(['data-onepage-section' => 'step_decision_making']),
                Section::make(__('avg_processor_processing_record.step_system'))
                    ->schema(AvgProcessorProcessingRecordResourceFormSchemas::getSystem())
                    ->extraAttributes(['data-onepage-section' => 'step_system']),
                Section::make(__('avg_processor_processing_record.step_security'))
                    ->schema(AvgProcessorProcessingRecordResourceFormSchemas::getSecurity())
                    ->extraAttributes(['data-onepage-section' => 'step_security']),
                Section::make(__('avg_processor_processing_record.step_passthrough'))
                    ->schema(AvgProcessorProcessingRecordResourceFormSchemas::getPassthrough())
                    ->extraAttributes(['data-onepage-section' => 'step_passthrough']),
                Section::make(__('avg_processor_processing_record.step_geb_pia'))
                    ->schema(AvgProcessorProcessingRecordResourceFormSchemas::getGebPia())
                    ->extraAttributes(['data-onepage-section' => 'step_geb_pia']),
                Section::make(__('avg_processor_processing_record.step_contact_person'))
                    ->schema(AvgProcessorProcessingRecordResourceFormSchemas::getContactPerson())
                    ->extraAttributes(['data-onepage-section' => 'step_contact_person']),
                Section::make(__('avg_processor_processing_record.step_attachments'))
                    ->schema(AvgProcessorProcessingRecordResourceFormSchemas::getAttachments())
                    ->extraAttributes(['data-onepage-section' => 'step_attachments']),
                Section::make(__('avg_processor_processing_record.step_remarks'))
                    ->schema(AvgProcessorProcessingRecordResourceFormSchemas::getRemarks())
                    ->extraAttributes(['data-onepage-section' => 'step_remarks']),
            ]);
    }
}
