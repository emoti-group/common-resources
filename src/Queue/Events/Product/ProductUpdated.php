<?php

declare(strict_types=1);

namespace Emoti\CommonResources\Queue\Events\Product;

use Emoti\CommonResources\Enums\Lang;
use Emoti\CommonResources\Queue\Events\AbstractEmotiEvent;
use Emoti\CommonResources\Queue\Events\EmotiEventInterface;
use Ramsey\Uuid\UuidInterface;

/**
 * @property list<array{lang: string, value: string}> $generalCategoryNames
 * @property list<array{externalId: int, urlPerLang: list<Lang, string>, price: float, priceBeforeDiscount: ?float, discountPercentage: ?float, type: string, value: array<string, string>, label: array<string, string>}> $upsellProducts
 * @property null|list<array{lang: string, value: string}> $parentGeneralCategoryNames
 * @property list<array{lang: string, value: string}> $titles
 * @property list<array{lang: string, value: string}> $descriptions
 * @property list<array{lang: string, value: string}> $seoDescriptions
 * @property list<array{lang: string, value: list<array{id: string, title: string, price: float, url: string}>}> $variations
 * @property list<string> $tags
 * @property null|array{average: float, reviewsCount: int, key: string} $rating
 * @property list<string> $pictures
 * @property list<string> $videos
 * @property null|list<array{lat: float, long: float, city: string}> $locations
 * @property list<array{lat: float, long: float, address: list<array{lang: string, value: string}>}> $legacyLocations
 * @property null|list<array{id: string, name: array<Lang, string>, type: string}> $fittingLocations
 * @property list<int> $packageChildrenIds Ids of products that belong to this product. Empty when isPackage property is false.
 * @property list<string> $cacheTagsToInvalidate Cache tags of OLD entities that were attached to the product, but they are not anymore. Example: locations that were removed from the product.
 * @property array<Lang, string> $urlsPerLang
 * @property array{
 *      equipment: array{lang: string, value: string|null}, 
 *      duration: array{lang: string, value: string|null}, 
 *      participants: array{lang: string, value: string|null}, 
 *      weather: array{lang: string, value: string|null},
 *      important: array{lang: string, value: string|null},
 *      includes: array{lang: string, value: string|null}
 * } $legacyDetails
 * @property array{
 *      summary: list<array{lang: string, value: string}>,
 *      location: list<array{lang: string, value: string}>,
 *      participants: list<array{lang: string, value: string}>,
 *      duration: list<array{lang: string, value: string}>,
 *      equipment: list<array{lang: string, value: string}>,
 *      weather: list<array{lang: string, value: string}>,
 *      important: list<array{lang: string, value: string}>,
 *      includes: list<array{lang: string, value: string}>,
 *      process: list<array{lang: string, value: string}>,
 *      additionalInfo: list<array{lang: string, value: string}>,
 *      showAdditionalInfo: list<array{lang: string, value: bool}>
 *  } $details
 * @property list<array{id: int, price: float}> $priceVariants
 * @property list<int> $recommendedProductIds
 * @property ?string $validTill Absolute CMS date in Y-m-d. Null when empty.
 */
final class ProductUpdated extends AbstractEmotiEvent implements EmotiEventInterface
{
    public function __construct(
        public int $id,
        public ?int $parentId,
        public string $status,
        public string $cmsName,
        public string $type,
        public int $generalCategoryId,
        public array $generalCategoryNames,
        public string $generalCategoryCmsName,
        public ?int $parentGeneralCategoryId,
        public ?array $parentGeneralCategoryNames,
        public ?string $parentGeneralCategoryCmsName,
        public array $marketingCategoryIds,
        public int $supplierId,
        public string $supplier,
        public string $supplier_path,
        public ?string $upsellDimensionType,
        public ?string $upsellDimensionValue,
        public array $titles,
        public array $descriptions,
        public array $tags,
        public ?array $rating,
        public array $pictures,
        public float $costprice,
        public float $priceBeforeDiscount,
        public float $priceAfterDiscount,
        public int $discountPercent,
        public int $participantsFrom,
        public int $participantsTo,
        public string $url,
        public array $categoriesIdsWhereHighlighted,
        public array $categoriesIdsWhereRecommended,
        public bool $isPackage,
        public ?int $giftcardParentId,
        public ?int $numberOfExperiences,
        public ?string $activityLevel,
        public ?string $romanticismLevel,
        public ?string $adrenalineLevel,
        public ?string $ageLevel,
        public array $locations,
        public array $fittingLocations,
        public float $locationRadius,
        public bool $isOnline,
        public bool $isDelivery,
        public float $qs,
        public array $packageChildrenIds = [],
        public array $multigiftChildrenIds = [],
        public bool $isGlobal = false, // remove default value after migration period
        public array $cacheTagsToInvalidate = [],
        public array $urlsPerLang = [],
        public array $upsellProducts = [],
        public ?string $supplier_logo = null,
        public array $videos = [],
        public array $priceVariants = [],
        public array $legacyDetails = [],
        public array $details = [],
        public ?int $validity = null,
        public ?string $validTill = null,
        public array $recommendedProductIds = [],
        public float $lowestPrice30Days = 0.0,
        public ?int $remainingProductsInCampaign = null,
        public array $seoDescriptions = [],
        public array $variations = [],
        public array $legacyLocations = [],
        public bool $isHandledByPartnerCodes = false,
        public ?string $event_hash = null,
    ) {
        $this->event_hash ??= $this->getHash();
    }

    public static function routingName(): string
    {
        return 'product.updated';
    }

    public static function version(): int
    {
        return 1;
    }

    public function resourceId(): int
    {
        return $this->id;
    }

    public function resourceUuid(): ?UuidInterface
    {
        return null;
    }

    private function getHash(): string
    {
        $data = $this->data();
        unset($data['event_hash']);
        return md5(serialize($data));
    }
}
