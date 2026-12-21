<?php

declare(strict_types=1);

namespace App\Filament\Resources\AvgResponsibleProcessingRecordResource;

use App\Config\Feature;
use App\Filament\Forms\Components\ProcessingRecordStep;
use App\Filament\Forms\Components\ProcessingRecordWizard;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

use function __;

class AvgResponsibleProcessingRecordResourceForm
{
    public static function stepsForm(Schema $schema): Schema
    {
        return $schema
            ->components([
                ProcessingRecordWizard::make()
                    ->schema([
                        ProcessingRecordStep::make(__('avg_responsible_processing_record.step_processing_name'))
                            ->schema(AvgResponsibleProcessingRecordResourceFormSchemas::getProcessingName()),
                        ProcessingRecordStep::make(__('avg_responsible_processing_record.step_responsible'))
                            ->schema(AvgResponsibleProcessingRecordResourceFormSchemas::getResponsible()),
                        ProcessingRecordStep::make(__('avg_responsible_processing_record.step_processor'))
                            ->schema(AvgResponsibleProcessingRecordResourceFormSchemas::getProcessor()),
                        ProcessingRecordStep::make(__('avg_responsible_processing_record.step_receiver'))
                            ->schema(AvgResponsibleProcessingRecordResourceFormSchemas::getReceiver()),
                        ProcessingRecordStep::make(__('avg_responsible_processing_record.step_processing_goal'))
                            ->schema(AvgResponsibleProcessingRecordResourceFormSchemas::getProcessingGoal()),
                        ProcessingRecordStep::make(__('avg_responsible_processing_record.step_stakeholder_data'))
                            ->schema(AvgResponsibleProcessingRecordResourceFormSchemas::getStakeholder()),
                        ProcessingRecordStep::make(__('avg_responsible_processing_record.step_decision_making'))
                            ->schema(AvgResponsibleProcessingRecordResourceFormSchemas::getDecisionMaking()),
                        ProcessingRecordStep::make(__('avg_responsible_processing_record.step_system'))
                            ->schema(AvgResponsibleProcessingRecordResourceFormSchemas::getSystem()),
                        ProcessingRecordStep::make(__('avg_responsible_processing_record.step_security'))
                            ->schema(AvgResponsibleProcessingRecordResourceFormSchemas::getSecurity()),
                        ProcessingRecordStep::make(__('avg_responsible_processing_record.step_passthrough'))
                            ->schema(AvgResponsibleProcessingRecordResourceFormSchemas::getPassthrough()),
                        ProcessingRecordStep::make(__('avg_responsible_processing_record.step_geb_dpia'))
                            ->schema(AvgResponsibleProcessingRecordResourceFormSchemas::getGebDpia()),
                        ProcessingRecordStep::make(__('avg_responsible_processing_record.step_contact_person'))
                            ->schema(AvgResponsibleProcessingRecordResourceFormSchemas::getContactPerson()),
                        ProcessingRecordStep::make(__('avg_responsible_processing_record.step_attachments'))
                            ->schema(AvgResponsibleProcessingRecordResourceFormSchemas::getAttachments()),
                        ProcessingRecordStep::make(__('avg_responsible_processing_record.step_remarks'))
                            ->schema(AvgResponsibleProcessingRecordResourceFormSchemas::getRemarks()),
                        ProcessingRecordStep::make(__('avg_responsible_processing_record.step_publish'))
                            ->schema(AvgResponsibleProcessingRecordResourceFormSchemas::getPublish())
                            ->visible(Feature::publishingEnabled()),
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
                Section::make(__('avg_responsible_processing_record.step_processing_name'))
                    ->schema(AvgResponsibleProcessingRecordResourceFormSchemas::getProcessingName())
                    ->extraAttributes(['data-onepage-section' => 'step_processing_name']),
                Section::make(__('avg_responsible_processing_record.step_responsible'))
                    ->schema(AvgResponsibleProcessingRecordResourceFormSchemas::getResponsible())
                    ->extraAttributes(['data-onepage-section' => 'step_responsible']),
                Section::make(__('avg_responsible_processing_record.step_processor'))
                    ->schema(AvgResponsibleProcessingRecordResourceFormSchemas::getProcessor())
                    ->extraAttributes(['data-onepage-section' => 'step_processor']),
                Section::make(__('avg_responsible_processing_record.step_receiver'))
                    ->schema(AvgResponsibleProcessingRecordResourceFormSchemas::getReceiver())
                    ->extraAttributes(['data-onepage-section' => 'step_receiver']),
                Section::make(__('avg_responsible_processing_record.step_processing_goal'))
                    ->schema(AvgResponsibleProcessingRecordResourceFormSchemas::getProcessingGoal())
                    ->extraAttributes(['data-onepage-section' => 'step_processing_goal']),
                Section::make(__('avg_responsible_processing_record.step_stakeholder_data'))
                    ->schema(AvgResponsibleProcessingRecordResourceFormSchemas::getStakeholder())
                    ->extraAttributes(['data-onepage-section' => 'step_stakeholder_data']),
                Section::make(__('avg_responsible_processing_record.step_decision_making'))
                    ->schema(AvgResponsibleProcessingRecordResourceFormSchemas::getDecisionMaking())
                    ->extraAttributes(['data-onepage-section' => 'step_decision_making']),
                Section::make(__('avg_responsible_processing_record.step_system'))
                    ->schema(AvgResponsibleProcessingRecordResourceFormSchemas::getSystem())
                    ->extraAttributes(['data-onepage-section' => 'step_system']),
                Section::make(__('avg_responsible_processing_record.step_security'))
                    ->schema(AvgResponsibleProcessingRecordResourceFormSchemas::getSecurity())
                    ->extraAttributes(['data-onepage-section' => 'step_security']),
                Section::make(__('avg_responsible_processing_record.step_passthrough'))
                    ->schema(AvgResponsibleProcessingRecordResourceFormSchemas::getPassthrough())
                    ->extraAttributes(['data-onepage-section' => 'step_passthrough']),
                Section::make(__('avg_responsible_processing_record.step_geb_dpia'))
                    ->schema(AvgResponsibleProcessingRecordResourceFormSchemas::getGebDpia())
                    ->extraAttributes(['data-onepage-section' => 'step_geb_dpia']),
                Section::make(__('avg_responsible_processing_record.step_contact_person'))
                    ->schema(AvgResponsibleProcessingRecordResourceFormSchemas::getContactPerson())
                    ->extraAttributes(['data-onepage-section' => 'step_contact_person']),
                Section::make(__('avg_responsible_processing_record.step_attachments'))
                    ->schema(AvgResponsibleProcessingRecordResourceFormSchemas::getAttachments())
                    ->extraAttributes(['data-onepage-section' => 'step_attachments']),
                Section::make(__('avg_responsible_processing_record.step_remarks'))
                    ->schema(AvgResponsibleProcessingRecordResourceFormSchemas::getRemarks())
                    ->extraAttributes(['data-onepage-section' => 'step_remarks']),
                Section::make(__('avg_responsible_processing_record.step_publish'))
                    ->schema(AvgResponsibleProcessingRecordResourceFormSchemas::getPublish())
                    ->extraAttributes(['data-onepage-section' => 'step_publish'])
                    ->visible(Feature::publishingEnabled()),
            ]);
    }
}
