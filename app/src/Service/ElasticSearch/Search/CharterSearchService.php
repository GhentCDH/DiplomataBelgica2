<?php

namespace App\Service\ElasticSearch\Search;

use App\Helper\DibeQueryToElasticQuery;
use App\Service\ElasticSearch\Base\AbstractSearchService;

class CharterSearchService extends AbstractSearchService
{
    const indexName = "charter";
    private int $actorLimit = 3;

    protected function initSearchConfig(): array {
        $searchFilters = [
            'id' => ['type' => self::FILTER_NUMERIC],

            // filter by language.id
            'charter_language' => [
                'type' => self::FILTER_OBJECT_ID,
                'field' => 'language'
            ],

            'charter_place_name' => [
                'type' => self::FILTER_OBJECT_ID,
                'field' => 'place'
            ],
            
            'has_images' => [
                'type' => self::FILTER_EXISTS,
                'field' => 'has_images'
            ],

            'dating_scholary_nested' => [
                'type' => self::FILTER_NESTED_MULTIPLE,
                'nestedPath' => 'datations',
                'aggregationFilter' => false, // filter can be applied before aggregations
                'filters' => [
                    'dating_scholary' => [
                        'type' => self::FILTER_DMY_RANGE,
                        'field' => 'time'
                    ],
                    'dating_scholary_preferential' => [
                        'type' => self::FILTER_BOOLEAN,
                        'field' => 'preference',
                        'onlyFilterIfTrue' => true,
                        'trueValue' => 0,
                        'falseValue' => 1
                    ]
                ]
            ],

            // a charter can mention several dates: match from/till against the same date
            'dating_charter_nested' => [
                'type' => self::FILTER_NESTED_MULTIPLE,
                'nestedPath' => 'udt',
                'aggregationFilter' => false, // filter can be applied before aggregations
                'filters' => [
                    'dating_charter' => [
                        'type' => self::FILTER_DMY_RANGE,
                        'field' => 'udt',
                    ],
                ],
            ],

            // DiBe search syntax on the charter text only; search_text.full_text maps v/j to u/i like the texts
            'fulltext' => [
                'type' => self::FILTER_QUERYSTRING,
                'aggregationFilter' => false, // filter can be applied before aggregations
                'field' => 'search_text.full_text',
                'highlight' => ['fragment_size' => 160, 'number_of_fragments' => 2],
            ],

            'summary' => [
                'type' => self::FILTER_QUERYSTRING,
                'aggregationFilter' => false, // filter can be applied before aggregations
                'field' => 'summary'
            ],

            // plain full-text search box: words (no DiBe syntax) over the search_text bundle, ordered by relevance
            'q' => [
                'type' => self::FILTER_SIMPLE_QUERY,
                'aggregationFilter' => false, // filter can be applied before aggregations
                'operator' => 'and',
                'flags' => 'PHRASE|PREFIX|WHITESPACE', // "quotes" = phrase, trailing * = prefix, the rest is literal
                'relevance' => true,
                'fields' => [
                    'search_text.summary' => ['boost' => 3, 'highlight' => ['number_of_fragments' => 0]],
                    'search_text.actor_names' => ['boost' => 2, 'highlight' => ['number_of_fragments' => 0]],
                    'search_text.place_date' => ['boost' => 2, 'highlight' => ['number_of_fragments' => 0]],
                    'search_text.actor_places' => ['boost' => 1.5, 'highlight' => ['number_of_fragments' => 0]],
                    'search_text.full_text' => ['boost' => 1, 'highlight' => ['fragment_size' => 160, 'number_of_fragments' => 2]],
                ],
            ],
        ];

        // actor filters
        foreach( range(1, $this->actorLimit) as $index ) {
            $searchFilters["actors_{$index}"] = [
                'type' => self::FILTER_NESTED_MULTIPLE,
                'nestedPath' => 'actors',
                'filters' => [
                    "actor_name_full_name_{$index}:prefix" => [
                        'field' => 'name.name.normalized_text',
//                        'type' => self::FILTER_TEXT_PREFIX,
                        'type' => self::FILTER_KEYWORD_PREFIX,
                    ],
                    "actor_name_full_name_{$index}" => [
                        'field' => 'name',
                        'type' => self::FILTER_OBJECT_ID
                    ],
//                    "actor_name_full_name_{$index}" => [
//                        'field' => 'name',
//                        'type' => self::FILTER_OBJECT_ID
//                    ],
                    "actor_place_name_{$index}" => [
                        'field' => 'place',
                        'type' => self::FILTER_OBJECT_ID
                    ],
                    "actor_place_diocese_name_{$index}" => [
                        'field' => 'place.diocese',
                        'type' => self::FILTER_OBJECT_ID
                    ],
                    "actor_place_principality_name_{$index}" => [
                        'field' => 'place.principality',
                        'type' => self::FILTER_OBJECT_ID
                    ],
                    "actor_capacity_{$index}" => [
                        'field' => 'capacity',
                        'type' => self::FILTER_OBJECT_ID
                    ],
                    "actor_role_{$index}" => [
                        'field' => 'role',
                        'type' => self::FILTER_OBJECT_ID
                    ],
                    "actor_order_name_{$index}" => [
                        'field' => 'order',
                        'type' => self::FILTER_OBJECT_ID
                    ],
                ],
            ];
        }

        return $searchFilters;
    }

    protected function initAggregationConfig(): array {
        $searchFilters = $this->getSearchConfig();

        $aggregationFilters = [
            'charter_language' => [
                'type' => self::AGG_OBJECT_ID_NAME,
                'field' => 'language'
            ],

            'charter_place_name' => [
                'type' => self::AGG_OBJECT_ID_NAME,
                'field' => 'place',
            ],

            'actorPlaces' => [
                'type' => self::AGG_TERMS,
                'nestedPath' => 'actors',
                'field' => 'actors.place.hash',
                'filters' => [],
                'aggregations' => [
                    'name' => [
                        'type' => self::AGG_TERMS,
                        'field' => 'actors.place.name',
                        'formatter' => 'key'
                    ],
                    'latitude' => [
                        'type' => self::AGG_TERMS,
                        'field' => 'actors.place.latitude',
                        'formatter' => 'key'
                    ],
                    'longitude' => [
                        'type' => self::AGG_TERMS,
                        'field' => 'actors.place.longitude',
                        'formatter' => 'key'
                    ],
                    'actors' => [
                        // add actor info only if extended_place_info query parameter is set
                        'condition' => function($aggConfig, $arrFilterValues) use ($searchFilters) {
                            return isset($arrFilterValues['_raw']['extended_place_info']);
                        },
                        'type' => self::AGG_NUMERIC,
                        'field' => 'actors.id',
                        'aggregations' => [
                            'label' => [
                                'type' => self::AGG_TERMS,
                                'field' => 'actors.label',
                                'formatter' => 'key'
                            ],
                            'roles' => [
                                'type' => self::AGG_TERMS,
                                'field' => 'actors.role.id',
                                'formatter' => 'facet',
                                'aggregations' => [
                                    'charters' => [
                                        'type' => self::AGG_REVERSE_NESTED,
                                        'aggregations' => [
                                            'charter_id' => [
                                                'type' => self::AGG_TERMS,
                                                'field' => 'id',
                                                'formatter' => 'keys'
                                            ]
                                        ]
                                    ]
                                ]
                            ],
                        ]
                    ]
                ]
            ],

            'charterPlaces' => [
                'type' => self::AGG_TERMS,
                'field' => 'place.hash',
                'aggregations' => [
                    'name' => [
                        'type' => self::AGG_TERMS,
                        'field' => 'place.name',
                        'formatter' => 'key'
                    ],
                    'latitude' => [
                        'type' => self::AGG_TERMS,
                        'field' => 'place.latitude',
                        'formatter' => 'key'
                    ],
                    'longitude' => [
                        'type' => self::AGG_TERMS,
                        'field' => 'place.longitude',
                        'formatter' => 'key'
                    ],
                    'charter_id' => [
                        'type' => self::AGG_NUMERIC,
                        'field' => 'id',
                        'formatter' => 'keys',
                    ]
                ]

            ],

//            'actors' => [
//                'type' => self::AGG_NUMERIC,
//                'field' => 'actors.id',
//                'nestedPath' => 'actors',
//                'filters' => [],
////                'filters' => [
////                    [
////                        'type' => self::BOOL_QUERY_OR,
////                        'filters' => [
////                            [
////                                'type' => self::BOOL_QUERY_AND,
////                                'filters' => $searchFilters[ "actors_1" ]['filters'] ?? []
////                            ],
////                            [
////                                'type' => self::BOOL_QUERY_AND,
////                                'filters' => $searchFilters[ "actors_2" ]['filters'] ?? []
////                            ],
////                            [
////                                'type' => self::BOOL_QUERY_AND,
////                                'filters' => $searchFilters[ "actors_3" ]['filters'] ?? []
////                            ]
////                        ]
////                    ]
////                ],
//                'aggregations' => [
//                    'label' => [
//                        'type' => self::AGG_TERMS,
//                        'field' => 'actors.label',
//                        'formatter' => 'key'
//                    ],
//                    'place_id' => [
//                        'type' => self::AGG_TERMS,
//                        'field' => 'actors.place.id',
//                        'formatter' => 'key'
//                    ],
//                    'latitude' => [
//                        'type' => self::AGG_TERMS,
//                        'field' => 'actors.place.latitude',
//                        'formatter' => 'key'
//                    ],
//                    'longitude' => [
//                        'type' => self::AGG_TERMS,
//                        'field' => 'actors.place.longitude',
//                        'formatter' => 'key'
//                    ],
//                    'role_id' => [
//                        'type' => self::AGG_TERMS,
//                        'field' => 'actors.role.id',
//                        'formatter' => 'facet'
//                    ],
//                    'charters' => [
//                        'type' => self::AGG_REVERSE_NESTED,
//                        'aggregations' => [
//                            'charter_id' => [
//                                'type' => self::AGG_TERMS,
//                                'field' => 'id',
//                                'formatter' => 'keys'
//                            ]
//                        ]
//                    ]
//
//                ]
//            ]
        ];


// simpelere config:
// - create nested aggregation
// - add subaggregations for each actor property, add filters that apply to that subaggregation
// -
//        foreach( range(1, $this->actorLimit) as $index ) {
//            $agg['actor_1'] = [
//                'type' => self::AGG_NESTED,
//                'nestedPath' => 'actors',
//                'aggregations' => [
//                    "actor_name_full_name_{$index}" => [
//                        'type' => self::AGG_OBJECT_ID_NAME,
//                        'field' => 'actors.name',
//                        'filters' => $searchFilters[ "actors_{$index}" ]['filters'],
//                        'safeLimit' => 100,
//                    ],
//                    "actor_place_name_{$index}" => [
//                        'type' => self::AGG_OBJECT_ID_NAME,
//                        'field' => 'actors.place',
//                        'filters' => $searchFilters[ "actors_{$index}" ]['filters'],
//                    ],
//                    "actor_place_diocese_name_{$index}" => [
//                        'type' => self::AGG_OBJECT_ID_NAME,
//                        'field' => 'actors.place.diocese',
//                        'filters' => $searchFilters[ "actors_{$index}" ]['filters'],
//                    ],
//                    "actor_place_principality_name_{$index}" => [
//                        'type' => self::AGG_OBJECT_ID_NAME,
//                        'field' => 'actors.place.principality',
//                        'filters' => $searchFilters[ "actors_{$index}" ]['filters'],
//                    ],
//                    "actor_capacity_{$index}" => [
//                        'type' => self::AGG_OBJECT_ID_NAME,
//                        'field' => 'actors.capacity',
//                        'filters' => $searchFilters[ "actors_{$index}" ]['filters'],
//                    ],
//                    "actor_role_{$index}" => [
//                        'type' => self::AGG_OBJECT_ID_NAME,
//                        'field' => 'actors.role',
//                        'filters' => $searchFilters[ "actors_{$index}" ]['filters'],
//                    ],
//                    "actor_order_name_{$index}" => [
//                        'type' => self::AGG_OBJECT_ID_NAME,
//                        'field' => 'actors.order',
//                        'filters' => $searchFilters[ "actors_{$index}" ]['filters'],
//                    ],
//                ]
//            ];
//        }

        // actor filters
        foreach( range(1, $this->actorLimit) as $index ) {
            $agg = [
                "actor_name_full_name_{$index}" => [
                    'type' => self::AGG_OBJECT_ID_NAME,
                    'field' => 'name',
                    'nestedPath' => 'actors',
                    'filters' => $searchFilters[ "actors_{$index}" ]['filters'],
                    'safeLimit' => 100,
                ],
                "actor_place_name_{$index}" => [
                    'type' => self::AGG_OBJECT_ID_NAME,
                    'field' => 'place',
                    'nestedPath' => 'actors',
                    'filters' => $searchFilters[ "actors_{$index}" ]['filters'],
                ],
                "actor_place_diocese_name_{$index}" => [
                    'type' => self::AGG_OBJECT_ID_NAME,
                    'field' => 'place.diocese',
                    'nestedPath' => 'actors',
                    'filters' => $searchFilters[ "actors_{$index}" ]['filters'],
                ],
                "actor_place_principality_name_{$index}" => [
                    'type' => self::AGG_OBJECT_ID_NAME,
                    'field' => 'place.principality',
                    'nestedPath' => 'actors',
                    'filters' => $searchFilters[ "actors_{$index}" ]['filters'],
                ],
                "actor_capacity_{$index}" => [
                    'type' => self::AGG_OBJECT_ID_NAME,
                    'field' => 'capacity',
                    'nestedPath' => 'actors',
                    'filters' => $searchFilters[ "actors_{$index}" ]['filters'],
                ],
                "actor_role_{$index}" => [
                    'type' => self::AGG_OBJECT_ID_NAME,
                    'field' => 'role',
                    'nestedPath' => 'actors',
                    'filters' => $searchFilters[ "actors_{$index}" ]['filters'],
                    // diplomatic order: issuer, author of the actio juridica (disposant), beneficiary
                    'sortOrder' => [2, 1, 3, 4],
                ],
                "actor_order_name_{$index}" => [
                    'type' => self::AGG_OBJECT_ID_NAME,
                    'field' => 'order',
                    'nestedPath' => 'actors',
                    'filters' => $searchFilters[ "actors_{$index}" ]['filters'],
                ],
            ];
            if ($index > 1) {
                foreach($agg as $key => $value) {
                    $agg[$key]['condition'] = $this->actorCondition($index);
                }
            }
            $aggregationFilters = array_merge($aggregationFilters, $agg);
        }

        return $aggregationFilters;
    }

    protected function getDefaultSearchParameters(): array {
        return [
            'limit' => 25,
            'page' => 1,
            'ascending' => 1,
            'orderBy' => ['date_sort'],
        ];
    }

    protected function getRelevanceTiebreakers(): array
    {
        return ['date_sort' => 'asc', 'id' => 'asc'];
    }

    protected function getSourceExcludes(): array
    {
        return ['search_text'];
    }

    protected function sanitizeSearchResult(array $result): array
    {
        $returnProps = ['id', 'published', 'summary', 'actors','datations', 'date_sort', '_highlight', '_score'];

        $result = array_intersect_key($result, array_flip($returnProps));

        return $result;
    }

    protected function sanitizeSearchParameters(array $params, bool $merge_defaults = true): array
    {
        // convert orderBy field to elastic field expression
        if (isset($params['orderBy'])) {
            switch ($params['orderBy']) {
                case 'id':
                case 'date_sort':
                case '_score': // relevance, while filters[q] is set (see buildSort)
                    $params['orderBy'] = [ $params['orderBy'] ];
                    break;
                default:
                    unset($params['orderBy']);
                    break;
            }
        }
        return parent::sanitizeSearchParameters($params);
    }

    protected function sanitizeSearchFilters(array $params): array
    {
        // convert summary/fulltext search syntax
        if (isset($params['summary'])) {
            $params['summary'] = DibeQueryToelasticQuery::translate($params['summary']);
        }
        if (isset($params['fulltext'])) {
            $params['fulltext'] = DibeQueryToelasticQuery::translate($params['fulltext']);
        }

        return parent::sanitizeSearchFilters($params);
    }

    protected function actorCondition(int $index): \Closure
    {
        $getActorProperties = fn($i) => [
            "actor_name_full_name_{$i}",
            "actor_place_name_{$i}",
            "actor_place_diocese_name_{$i}",
            "actor_place_principality_name_{$i}",
            "actor_capacity_{$i}",
            "actor_role_{$i}",
            "actor_order_name_{$i}",
        ];

        return function($aggConfig, $arrFilterValues) use ($index, $getActorProperties) {
            // check if any of the current & previous actor filters have a value
            $indexes = array_filter([$index, $index > 1 ? ($index - 1) : null]);
            foreach($indexes as $i) {
                $actorProperties = $getActorProperties($i);
                foreach($actorProperties as $actorProperty) {
                    if (isset($arrFilterValues[$actorProperty]) && $arrFilterValues[$actorProperty]['value']) {
                        return true;
                    }
                }
            }
            return false;
        };
    }
}
