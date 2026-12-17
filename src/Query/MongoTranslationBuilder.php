<?php declare(strict_types=1);

namespace Rat\Translatable\Query;

use MongoDB\Laravel\Query\Builder;

/**
 * Compile localized MongoDB sorting into an aggregation pipeline.
 */
class MongoTranslationBuilder extends Builder
{
    /**
     * Store localized sort specifications by their temporary field names.
     * @var array
     */
    private array $translationOrders = [];

    /**
     * Register a localized sort field for the MongoDB aggregation pipeline.
     * @param string $collection
     * @param string $type
     * @param string $id
     * @param string $locale
     * @param string $key
     * @param string $direction
     * @return void
     */
    public function orderByTranslation(string $collection, string $type, string $id, string $locale, string $key, string $direction): void
    {
        $order = compact('collection', 'type', 'id', 'locale', 'key');
        $alias = '__locale_'.hash('sha256', serialize($order));
        $this->translationOrders[$alias] = $order;
        $this->orderBy($alias, $direction);
    }

    /**
     * Convert the driver's final find command, leaving pagination counts untouched.
     * @return array<string, mixed[]>
     */
    public function toMql(): array
    {
        $command = parent::toMql();
        if (!$this->translationOrders || !isset($command['find'])) {
            return $command;
        }

        [$filter, $options] = $command['find'];
        $orders = $options['sort'] ?? [];
        if (!array_intersect_key($orders, $this->translationOrders)) {
            return $command;
        }

        $pipeline = $filter ? [['$match' => $filter]] : [];
        // Wrap the document so temporary fields never overwrite user data.
        $pipeline[] = ['$replaceWith' => ['doc' => '$$ROOT']];
        $sort = [];
        foreach ($orders as $alias => $direction) {
            if (!isset($this->translationOrders[$alias])) {
                $sort["doc.$alias"] = $direction;
                continue;
            }

            $order = $this->translationOrders[$alias];
            $id = $order['id'] === 'id' ? '_id' : $order['id'];
            $key = $order['key'];
            $path = '$doc.'.$id;
            // DocumentModel exposes BSON ObjectIds as strings through getKey().
            $pipeline[] = ['$lookup' => [
                'from' => $order['collection'],
                'let' => ['owner' => ['$cond' => [
                    ['$eq' => [['$type' => $path], 'objectId']], ['$toString' => $path], $path,
                ]]],
                'pipeline' => [
                    ['$match' => [
                        'model_type' => $order['type'],
                        'locale' => $order['locale'],
                        '$expr' => ['$eq' => ['$model_id', '$$owner']],
                    ]],
                    ['$project' => ['_id' => 0, "strings.$key" => 1]],
                ],
                'as' => 'translated',
            ]];
            $pipeline[] = ['$set' => [$alias => ['$ifNull' => [
                ['$arrayElemAt' => ['$translated.strings.'.$key, 0]], '$doc.'.$key,
            ]]]];
            $sort[$alias] = $direction;
        }

        $pipeline[] = ['$sort' => $sort + ['doc._id' => 1]];
        $pipeline[] = ['$replaceWith' => '$doc'];
        foreach (['skip', 'limit', 'projection'] as $option) {
            if (isset($options[$option])) {
                $stage = $option === 'projection' ? '$project' : '$'.$option;
                $pipeline[] = [$stage => $options[$option]];
            }
        }
        unset($options['sort'], $options['skip'], $options['limit'], $options['projection']);

        return ['aggregate' => [$pipeline, $options]];
    }
}
