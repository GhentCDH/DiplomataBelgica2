-- Data fixes from the review of 6/12/2026 (issue #180).
-- The source database has to be fixed too (Philippe), or a next import brings the errors back.
-- Safe to run twice. Reindex charters and traditions afterwards.

-- 1. Repository locations: location_nl held the French name and location_fr the Dutch name
--    for these Dutch-speaking places.

--    A join, not "set location_nl = location_fr, location_fr = location_nl": MariaDB assigns left to right.

update repository r
join (
    select 'Aalst' as nl, 'Alost' as fr
    union all select 'Antwerpen' as nl, 'Anvers' as fr
    union all select 'Brugge' as nl, 'Bruges' as fr
    union all select 'Diksmuide' as nl, 'Dixmude' as fr
    union all select 'Gent' as nl, 'Gand' as fr
    union all select 'Ieper' as nl, 'Ypres' as fr
    union all select 'Kortrijk' as nl, 'Courtrai' as fr
    union all select 'Leuven' as nl, 'Louvain' as fr
    union all select 'Mechelen' as nl, 'Malines' as fr
    union all select 'Middelburg' as nl, 'Middelbourg' as fr
    union all select 'Nieuwpoort' as nl, 'Nieuport' as fr
    union all select 'Oudenaarde' as nl, 'Audenarde' as fr
    union all select 'S.Truiden' as nl, 'S.Trond' as fr
    union all select 'Tongeren' as nl, 'Tongres' as fr
) place_name on r.location_nl = place_name.fr and r.location_fr = place_name.nl
set r.location_nl = place_name.nl,
    r.location_fr = place_name.fr;

-- 2. Codex institution names in French: waits for Philippe's confirmation (see #180).

-- 4. Literal 'NULL' strings instead of NULL.

update codex set pages = null where pages = 'NULL';
update codex set stein_number = null where stein_number = 'NULL';

update copy set repository_reference_number = null where repository_reference_number = 'NULL';
update copy set codex_sequence_number = null where codex_sequence_number = 'NULL';

update place set diocese_explanation_nl = null where diocese_explanation_nl = 'NULL';
update place set diocese_explanation_fr = null where diocese_explanation_fr = 'NULL';
update place set diocese_explanation_en = null where diocese_explanation_en = 'NULL';

update place_localisation set echelon_5_nl = null where echelon_5_nl = 'NULL';
update place_localisation set echelon_5_fr = null where echelon_5_fr = 'NULL';
update place_localisation set echelon_5_en = null where echelon_5_en = 'NULL';

update repository set class_nl = null where class_nl = 'NULL';
update repository set class_fr = null where class_fr = 'NULL';
update repository set class_en = null where class_en = 'NULL';
