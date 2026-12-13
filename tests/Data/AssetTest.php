<?php

namespace BlueFission\Tests\Data;

use BlueFission\Data\Asset;
use PHPUnit\Framework\TestCase;

final class AssetTest extends TestCase
{
    public function testAssetCarriesPolymorphicPayloadAndArtifactMetadata(): void
    {
        $asset = new Asset();
        $asset->protoId('asset.image.01')
            ->name('Cover image')
            ->assetType('image/png')
            ->payload(['uri' => 'media/cover.png', 'width' => 1200])
            ->materiality('digital');

        $snapshot = $asset->assetSnapshot();

        $this->assertSame('asset.image.01', $snapshot['id']);
        $this->assertSame('image/png', $snapshot['asset_type']);
        $this->assertSame('media/cover.png', $snapshot['payload']['uri']);
        $this->assertSame('digital', $snapshot['materiality']);
    }

    public function testAssetCanCarryPositionAndCollectiveMembership(): void
    {
        $asset = new Asset();
        $asset->coordinate('x', 10)
            ->coordinate('y', 20)
            ->collectiveKind('gallery')
            ->addMember('asset-child', 'child');

        $this->assertSame(10, $asset->coordinate('x'));
        $this->assertSame(20, $asset->coordinate('y'));
        $this->assertSame('gallery', $asset->collectiveKind());
        $this->assertSame(['child' => 'asset-child'], $asset->members());
    }
}
