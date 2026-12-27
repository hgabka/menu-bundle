<?php

namespace Hgabka\MenuBundle\Api;

use Hgabka\NodeBundle\Api\OpenApi\OpenApiProviderInterface;

/**
 * The endpoints of the menu bundle in the OpenAPI description of the node bundle.
 */
final readonly class MenuApiDescription implements OpenApiProviderInterface
{
    private const array STRING = ['type' => 'string'];

    private const array INTEGER = ['type' => 'integer'];

    private const array BOOLEAN = ['type' => 'boolean'];

    private const array NULLABLE_STRING = ['type' => ['string', 'null']];

    public function getOperations(): array
    {
        return [
            'hgabka_menu_api_menus' => $this->operation('The names of the menus', 'MenuNames'),
            'hgabka_menu_api_menu' => $this->operation('The tree of an edited menu', 'NamedMenu', [['name' => 'name', 'schema' => self::STRING], ['name' => 'locale', 'schema' => self::STRING]]),
        ];
    }

    public function getSchemas(): array
    {
        return [
            'MenuNames' => $this->object(['menus' => $this->listOf(self::STRING), 'locales' => $this->listOf(self::STRING)]),
            'NamedMenuItem' => $this->object(['id' => self::INTEGER, 'title' => self::STRING, 'url' => self::NULLABLE_STRING, 'newWindow' => self::BOOLEAN, 'children' => $this->listOf($this->ref('NamedMenuItem'))]),
            'NamedMenu' => $this->object(['name' => self::STRING, 'locale' => self::STRING, 'items' => $this->listOf($this->ref('NamedMenuItem'))]),
        ];
    }

    /**
     * @param list<array<string, mixed>> $parameters
     *
     * @return array<string, mixed>
     */
    private function operation(string $summary, string $schema, array $parameters = []): array
    {
        return [
            'summary' => $summary,
            'tags' => ['menus'],
            'parameters' => $parameters,
            'responses' => ['200' => ['description' => 'OK', 'content' => ['application/json' => ['schema' => $this->ref($schema)]]]],
        ];
    }

    /**
     * @param array<string, mixed> $properties
     * @param list<string>         $optional
     *
     * @return array<string, mixed>
     */
    private function object(array $properties, array $optional = []): array
    {
        return ['type' => 'object', 'required' => array_values(array_diff(array_keys($properties), $optional)), 'properties' => $properties];
    }

    /**
     * @param array<string, mixed> $items
     *
     * @return array<string, mixed>
     */
    private function listOf(array $items): array
    {
        return ['type' => 'array', 'items' => $items];
    }

    /**
     * @return array{'$ref': string}
     */
    private function ref(string $schema): array
    {
        return ['$ref' => '#/components/schemas/' . $schema];
    }
}
