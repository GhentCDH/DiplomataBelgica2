import type {SortOption} from "@ghentcdh/vue-search-kit";

type Translator = (key: string) => string

/** order, page size and page of a fresh charter search: by date, oldest first */
export const charterDefaultTableState = {
    orderBy: 'date_sort',
    orderAsc: true,
    rowsPerPage: 25,
    currentPage: 1,
}

/** orders offered next to the pagination; relevance only while the plain search box is used */
export const charterSortOptions = (t: Translator, hasQuery: boolean): SortOption[] => [
    ...(hasQuery ? [{label: t('charters.search.sort.relevance'), orderBy: '_score', orderAsc: false}] : []),
    {label: t('charters.search.sort.dateAsc'), orderBy: 'date_sort', orderAsc: true},
    {label: t('charters.search.sort.dateDesc'), orderBy: 'date_sort', orderAsc: false},
    {label: t('charters.search.sort.idAsc'), orderBy: 'id', orderAsc: true},
    {label: t('charters.search.sort.idDesc'), orderBy: 'id', orderAsc: false},
]
