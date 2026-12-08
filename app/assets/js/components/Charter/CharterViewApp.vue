<template>
    <div class="row d-flex flex-direction-row flex-nowrap align-items-stretch" v-if="charter">
        <article class="d-flex col-sm-8 overflow-hidden">
            <div class="scrollable scrollable--vertical pe-2 pbottom-large w-100">

                <h1 class="pbottom-default">{{ t('label.charterId') }} {{ charter.id }}</h1>

                <h2>{{ t('label.summaryAndDescription') }}</h2>

                <div v-if="markedCharterSummary" class="charter-summary mbottom-default" v-html="markedCharterSummary"></div>

                <div class="mbottom-default">
                    <LabelValue :label="t('label.language')" :value="charter.language" type="id_name"
                                :url="urlGeneratorIdName('charter_search', 'charter_language')" grid="4|8"></LabelValue>
                    <LabelValue :label="t('label.authenticity')" :value="charter.authenticity" type="id_name"
                                grid="4|8"></LabelValue>
                    <LabelValue :label="t('label.textualTradition')" :value="charter.text_subtype" type="id_name"
                                grid="4|8"></LabelValue>
                    <LabelValue :label="t('label.natureOfTheCharter')" :value="charter.nature" type="id_name"
                                grid="4|8"></LabelValue>
                </div>

                <template v-if="markedCharterFulltext">
                    <h2>{{ t('label.fullTextOfCharter') }}</h2>
                    <div class="col-10 pbottom-small">
                        <p class="charter-full-text" v-html="markedCharterFulltext">
                        </p>
                    </div>
                    <div v-if="charter.edition" class="mbottom-default">
                        <LabelValue :label="t('label.source')" :value="formatSource(charter.edition)" grid="4|8"></LabelValue>
                    </div>
                </template>

                <h2>{{ t('label.editionsAndSecondaryLiterature') }}</h2>

                <div v-if="editionsFormatted.length" class="mbottom-small">
                    <h3>{{ t('label.edition', editionsFormatted.length) }}</h3>

                    <ul class="list--references">
                        <li v-for="edition in editionsFormatted" :key="edition.id">
                            {{ edition.text }}
                            <InlineLinkList :linklist="edition.links"></InlineLinkList>
                        </li>
                    </ul>
                </div>

                <div v-if="secondaryLiteratureFormatted.length" class="mbottom-small">
                    <h3>{{ t('label.secondaryLiterature') }}</h3>

                    <ul class="list--references">
                        <li v-for="edition in secondaryLiteratureFormatted" :key="edition.id">
                            {{ edition.text }}
                            <InlineLinkList :linklist="edition.links"></InlineLinkList>
                        </li>
                    </ul>
                </div>

                <h2>{{ t('label.tradition') }}</h2>

                <div class="mbottom-small">
                    <LabelValue class="mbottom-default" :label="t('label.original')" :value="isOriginal" grid="4|8"></LabelValue>

                    <div class="ptop-small" v-for="original in originals" :key="original.id">
                        <a target="_blank" v-if="original.link" :href="original.link">{{ original.text }}</a>
                        <span v-else>{{ original.text }}</span>
                        <InlineLinkList :linklist="original.links"></InlineLinkList>
                    </div>
                </div>

                <div v-if="copies.length" class="mbottom-small">
                    <h3>{{ t('label.copies', copies.length) }}</h3>
                    <ul>
                        <li v-for="copy in copies" :key="copy.id">
                            <a target="_blank" v-if="copy.link" :href="copy.link">{{ copy.text }}</a>
                            <span v-else>{{ copy.text }}</span>
                            <InlineLinkList :linklist="copy.links"></InlineLinkList>
                        </li>
                    </ul>
                </div>

                <div v-if="codexes.length" class="mbottom-small">
                    <h3>{{ t('label.manuscripts') }}</h3>
                    <ul>
                        <li v-for="codex in codexes" :key="codex.id">
                            <a target="_blank" v-if="codex.link" :href="codex.link">{{ codex.text }}</a>
                            <span v-else>{{ codex.text }}</span>
                            <InlineLinkList :linklist="codex.links"></InlineLinkList>
                        </li>
                    </ul>
                </div>
                <!-- external image links are shown next to their original/copy/manuscript above -->
                <h2 v-if="charter.image_count > 0">{{ t('label.images') }}</h2>
                <div v-if="(charter.image_count>0)">
                    <ImageThumbnail :thumbnail-urls="getImageUrl(charter.images)" :text="markedCharterFulltext"/>
                </div>

                <h2>{{ t('label.map') }}</h2>

                <div id="map" class="map">
                    <actor-map :geojson="geojson" @marker-over="onMarkerOver" @marker-out="onMarkerOut">
                        <template #popup>
                            <div class="popup">
                                <div v-if="popupActor?.role?.name"><b>{{ popupActor?.role?.name }}</b></div>
                                <ActorDetailsFlat :actor="popupActor"/>
                            </div>
                        </template>
                    </actor-map>
                </div>

            </div>
        </article>
        <aside class="d-flex col-sm-4 overflow-hidden">
            <div class="padding-default bg-tertiary scrollable scrollable--vertical w-100">

                <Widget v-if="validContextAndResultSet()" :title="t('label.search')" :collapsed="false">
                    <div class="row mbottom-default">
                        <div class="form-group">
                            <span class="btn btn-sm btn-primary"
                                  @click="returnToSearchResult">{{ t('label.returnToSearchPage') }}</span>
                        </div>
                        <div class="col col-3" :class="{ disabled: context.searchIndex === 1}">
                            <span class="btn btn-sm btn-primary" @click="loadCharterByIndex(1)">
                                <i class="fa-solid fa-angles-left"></i>
                            </span>
                            <span class="btn btn-sm btn-primary" @click="loadCharterByIndex(context.searchIndex - 1)">
                                <i class="fa-solid fa-angle-left"></i>
                            </span>
                        </div>

                        <div class="col col-6 text-center"><span>{{ t('charter.resultIndexOfCount', {index: context.searchIndex, count: context.count}) }}</span></div>
                        <div class="col col-3 text-right" :class="{ disabled: context.searchIndex === context.count}">
                          
                            <span class="btn btn-sm btn-primary" @click="loadCharterByIndex(context.searchIndex + 1)">
                                <i class="fa-solid fa-angle-right"></i>
                            </span>
                            <span class="btn btn-sm btn-primary" @click="loadCharterByIndex( context.count)">
                                <i class="fa-solid fa-angles-right"></i>
                            </span>
                        </div>
                    </div>
                </Widget>

                <Widget :title="t('label.actors')">
                    <actor-list-detailed :label="t('label.issuer')"
                                         :label-plural="t('label.issuer', 2)" :actors="issuers"
                                         :url-generator="urlGeneratorIssuer"></actor-list-detailed>
                    <actor-list-detailed :label="t('label.authorOfTheActioJuridica')"
                                         :label-plural="t('label.authorOfTheActioJuridica', 2)"
                                         :actors="authors" :url-generator="urlGeneratorAuthors"></actor-list-detailed>
                    <actor-list-detailed :label="t('label.beneficiary')"
                                         :label-plural="t('label.beneficiary', 2)"
                                         :actors="beneficiaries"
                                         :url-generator="urlGeneratorBeneficiaries"></actor-list-detailed>
                </Widget>

                <Widget :title="t('label.date')">
                    <LabelValue :label="t('label.scholarlyDating(preferential)')" :value="formatDatations(preferentialDates)"
                                :inline="false"></LabelValue>
                    <LabelValue :label="t('label.scholarlyDating(any)')" :value="formatDatations(charter.datations)"
                                :inline="false"></LabelValue>
                    <LabelValue v-if="charter.udt" :label="t('label.dateInTheCharter')" :value="formatDates(charter.udt)"
                                :inline="false"></LabelValue>
                    <LabelValue :label="t('label.placeDate(inTheText)')" :value="charter.place_found_name"
                                :inline="false"></LabelValue>
                    <LabelValue v-if="charter.place" :label="t('label.placeDate(normalised)')"
                                :value="formatPlaceNormalised(charter.place)"
                                :url="createMapUrl(charter.place.latitude, charter.place.longitude)"
                                :inline="false"></LabelValue>
                </Widget>

            </div>
        </aside>
        <div
            v-if="openRequests"
            class="loading-overlay"
        >
            <div class="spinner"/>
        </div>
    </div>
</template>

<script setup lang="ts">

import {type Context, useSearchContext} from "@ghentcdh/vue-search-kit";
import {ref, computed, toValue, watch, toRef} from 'vue'

import Widget from '../Sidebar/Widget.vue'
import LabelValue from '../Sidebar/LabelValue.vue'
import InlineLinkList from '../InlineLinkList.vue'
import ImageThumbnail from '../ImageThumbnail.vue'
import ActorListDetailed from '../Actor/ActorListDetailed.vue'
import ActorMap from '@/components/Actor/ActorMap.vue'
import {normaliseRole, roleKey} from '@/components/Charter/roleColours'
import ActorDetailsFlat from '@/components/Actor/ActorDetailsFlat.vue'
import * as qs from "qs";
import charterRepository from "@/repositories/CharterRepository";
import {termsFromDibeKeywords, termsFromPlainQuery, useTextMarker, withLatinSpellings} from "@/composables/useTextMarker";
import {useSearchSyntax} from "@/composables/useSearchSyntax";

import {
    formatSource,
    formatDatations,
    formatCodex,
    formatSeparateCopies,
    formatEdition,
    formatOriginal,
    formatSecondaryLiterature,
    formatPlaceNormalised,
    formatDates,
} from "./Formatters.ts"
import {useI18n} from "vue-i18n";
import {useUrlGenerator} from "@/composables/useUrlGenerator.ts";
import {localizeUrl} from "@/composables/useLocaleSwitch";

const { t, locale } = useI18n();

const props = defineProps({
    initUrls: {
        type: String,
        required: true
    },
})

const urls = JSON.parse(props.initUrls)
const data = ref<{ charter: any }>({} as { charter: any })

const { createTraditionUrl, createMapUrl, getRoute } = useUrlGenerator(urls);

// Initialize
const segments = window.location.pathname.split('/');
const id = Number(segments[segments.length - 1]);
getCharter(id);


const openRequests = ref(false)
const popupActorId = ref<number | null>(null)

const charter = computed(() => data.value.charter)

const issuers = computed(() => charter.value.actors.filter(actor => actor.role.id === 2));
const authors = computed(() => charter.value.actors.filter(actor => actor.role.id === 1));
const beneficiaries = computed(() => charter.value.actors.filter(actor => [3, 4].includes(actor.role.id)));

const preferentialDates = computed(() => charter.value.datations.filter(datation => datation.preference === 0));

const isOriginal = computed(() => {
    if (!charter.value.originals) {
        return t("label.no");
    }
    for (const original of charter.value.originals) {
        if (original.charter_id === charter.value.id) {
            return t("label.yes");
        }
    }
    return t("label.no");
})

const originals = computed(() => charter.value.originals.map(o => formatOriginal(o, createTraditionUrl)).filter(Boolean));
const codexes = computed(() => charter.value.codexes.map(c => formatCodex(c, 'manuscript', createTraditionUrl)).filter(Boolean));
const copies = computed(() => formatSeparateCopies(charter.value.copies, createTraditionUrl));
const editionsFormatted = computed(() => charter.value.edition_indications.map(formatEdition).filter(Boolean));
const secondaryLiteratureFormatted = computed(() => charter.value.secondary_literature_indications.map(formatSecondaryLiterature).filter(Boolean));

const geojson = computed(() => {
    const geojson = {type: 'FeatureCollection', features: [] as any[]};
    for (const actor of charter.value.actors) {
        if (actor?.place?.latitude) {
            geojson.features.push({
                'type': 'Feature',
                'geometry': {
                    type: 'Point',
                    coordinates: [parseFloat(actor.place.longitude), parseFloat(actor.place.latitude)],
                },
                'properties': {
                    actorId: actor.id,
                    roleId: actor.role.id,
                    roleKey: roleKey(actor.role.id),
                    roleLabel: {1: 'A', 2: 'I', 3: 'B'}?.[normaliseRole(actor.role.id)],
                }
            })
        }
    }
    return geojson;
});

const popupActor = computed(() => popupActorId.value ? charter.value.actors.find(actor => actor.id === popupActorId.value) : null);

function urlGeneratorIssuer(route, filter, filter_defaults = {}) {
    return (value) => (getRoute(route) + '?' + qs.stringify({filters: {actor_role_1: 2, [filter]: value.id}}));
}

function urlGeneratorAuthors(route, filter, filter_defaults = {}) {
    return (value) => (getRoute(route) + '?' + qs.stringify({filters: {actor_role_1: 1, [filter]: value.id}}));
}

function urlGeneratorBeneficiaries(route, filter, filter_defaults = {}) {
    return (value) => (getRoute(route) + '?' + qs.stringify({filters: {actor_role_1: 3, [filter]: value.id}}));
}

function urlGeneratorIdName(route: string, filter: string, defaults = {}) {
    return (value: any) => `${getRoute(route)}?${qs.stringify({filters: {...defaults, [filter]: value.id}})}`;
}

function removeExtension(filename: string) {
    return filename.substring(0, filename.lastIndexOf('.')) || filename
}

function filenameCheck(filename: string) {
    return removeExtension(filename).replace('/', ':').replace('[^\d:-]', '')
}

function formatImageUrl(url: string) {
    const prefix = 'https://iiif.ghentcdh.ugent.be/iiif/images/dibe:'
    const suffix = '/full/256,/0/default.jpg'
    return prefix + filenameCheck(removeExtension(url)) + suffix
}

function getImageUrl(values: any[]) {
    return values.map(item => formatImageUrl(item.image_file))
}

function updateTitle(id: number) {
    document.title = t('charter.documentTitle', {id})
}

function onMarkerOver(feature: any) {
    popupActorId.value = feature.properties.actorId
}

function onMarkerOut() {
    popupActorId.value = null
}

//Context
const {
    context,
    initContextFromUrl,
    initResultSet,
    loadByIndex: loadCharterByIndex,
    returnToSearchResult,
    validContextAndResultSet,
    setOnIdChanged,
} = useSearchContext();

function getCharter(id: number) {
    charterRepository.get(id).then((response) => {
        data.value.charter = response.data;
        const currentUrl = window.location.href;
        const newUrl = currentUrl.replace(/(\/charters\/)\d+/, `$1${id}`);
        window.history.pushState(null, '', newUrl);
        updateTitle(id);
    });
}

setOnIdChanged((newId: number) => {
    getCharter(newId)
});

initContextFromUrl();
// the search may have been made in the other language (language switch keeps the context)
if (context.value.prevUrl) {
    context.value.prevUrl = localizeUrl(context.value.prevUrl, locale.value)
}
if (context.value.validReadContext && !context.value.ids) {
    let readContext: Context = toValue(context);
    initResultSet(readContext, (new URL(readContext.prevUrl)).pathname + "/paginate"); //TODO how to fix url in composition API?
}

const { getKeywords } = useSearchSyntax();

// words of the plain full-text search box (filters[q]) are marked in both the summary and the text
// (with the u/i spelling of words with v/j: the index matches those too)
const plainSearchKeywords = withLatinSpellings(termsFromPlainQuery(context.value.params.filters['q']))

const fulltextSearchString = context.value.params.filters['fulltext'] ?? "";
const fulltextSearchKeywords = [...termsFromDibeKeywords(getKeywords(fulltextSearchString)), ...plainSearchKeywords]

const summarySearchString = context.value.params.filters['summary'] ?? "";
const summarySearchKeywords = [...termsFromDibeKeywords(getKeywords(summarySearchString)), ...plainSearchKeywords]

const charterFulltext = computed(() => {
    return data.value.charter.full_text ? data.value.charter.full_text : "";
});

const charterSummary = computed(() => {
    return data.value.charter.summary ? data.value.charter.summary : "";
});

const {
    markedText: markedCharterFulltext
} = useTextMarker(charterFulltext, fulltextSearchKeywords, "bg-primary-light")

const {
    markedText: markedCharterSummary
} = useTextMarker(charterSummary, summarySearchKeywords, "bg-primary-light")
</script>


<style scoped lang="scss">
#charter-view-app {
    aside {
        .widget {
            border-bottom: 1px solid #e9ecef;
        }
    }
}
</style>