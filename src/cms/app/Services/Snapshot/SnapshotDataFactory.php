<?php

declare(strict_types=1);

namespace App\Services\Snapshot;

use App\Config\Feature;
use App\Models;
use App\Models\Snapshot;
use App\Models\SnapshotData;
use App\Services\Snapshot\SnapshotSource\AlgorithmRecordDataFactory;
use App\Services\Snapshot\SnapshotSource\AvgProcessorProcessingRecordDataFactory;
use App\Services\Snapshot\SnapshotSource\AvgResponsibleProcessingRecordDataFactory;
use App\Services\Snapshot\SnapshotSource\ContactPersonDataFactory;
use App\Services\Snapshot\SnapshotSource\DpiaRecordDataFactory;
use App\Services\Snapshot\SnapshotSource\ProcessorDataFactory;
use App\Services\Snapshot\SnapshotSource\ReceiverDataFactory;
use App\Services\Snapshot\SnapshotSource\ResponsibleDataFactory;
use App\Services\Snapshot\SnapshotSource\SystemDataFactory;
use App\Services\Snapshot\SnapshotSource\WpgProcessingRecordDataFactory;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use Webmozart\Assert\Assert;

class SnapshotDataFactory
{
    public function createDataForSnapshot(Snapshot $snapshot): SnapshotData
    {
        $snapshotDataFactory = $this->getSnapshotDataFactory($snapshot);

        // Without publishing a snapshot only has a private part. Keeping the
        // rule here rather than in the individual templates puts it in one
        // place and makes the null explicit: a null public_markdown is what
        // OrganisationPublishableRecordsService already reads as "not
        // publishable", so an empty rendered string would not do.
        $publishingEnabled = Feature::publishingEnabled();

        return SnapshotData::create([
            'snapshot_id' => $snapshot->id,
            'private_markdown' => $snapshotDataFactory->generatePrivateMarkdown($snapshot),
            'public_frontmatter' => $publishingEnabled ? $snapshotDataFactory->generatePublicFrontmatter($snapshot) : [],
            'public_markdown' => $publishingEnabled ? $snapshotDataFactory->generatePublicMarkdown($snapshot) : null,
        ]);
    }

    private function getSnapshotDataFactory(Snapshot $snapshot): SnapshotSourceDataFactory
    {
        $snapshotSource = $snapshot->snapshotSource;
        Assert::isInstanceOf($snapshotSource, Model::class);
        $className = $snapshotSource::class;

        $snapshotSourceDataFactory = match ($className) {
            Models\Algorithm\AlgorithmRecord::class => AlgorithmRecordDataFactory::class,
            Models\Avg\AvgProcessorProcessingRecord::class => AvgProcessorProcessingRecordDataFactory::class,
            Models\Avg\AvgResponsibleProcessingRecord::class => AvgResponsibleProcessingRecordDataFactory::class,
            Models\Dpia\DpiaRecord::class => DpiaRecordDataFactory::class,
            Models\Wpg\WpgProcessingRecord::class => WpgProcessingRecordDataFactory::class,

            Models\ContactPerson::class => ContactPersonDataFactory::class,
            Models\Processor::class => ProcessorDataFactory::class,
            Models\Receiver::class => ReceiverDataFactory::class,
            Models\Responsible::class => ResponsibleDataFactory::class,
            Models\System::class => SystemDataFactory::class,

            default => throw new InvalidArgumentException('missing snapshot-data factory for model'),
        };

        return new $snapshotSourceDataFactory();
    }
}
