> Heratio Help Center article. Category: Plugin Reference.

# GIS Spatial Search - User Guide

## Find Places by Where They Are on the Map

The GIS module adds spatial search for administrators and for tools that read
map data. It searches every place Heratio keeps coordinates, and answers in
JSON, so the results can go straight into a map or another system.

---

## Overview

The module provides three JSON addresses, all under `/admin/gis`:

- **Bounding box** (`/admin/gis/bbox`) - places inside a latitude and longitude
  rectangle, listed north to south.
- **Radius** (`/admin/gis/radius`) - places within a distance in kilometres of a
  centre point, nearest first, each with its distance.
- **GeoJSON** (`/admin/gis/geojson`) - every place with coordinates as a GeoJSON
  FeatureCollection of points.

They search five sources of coordinates:

| Source code | Where the coordinates come from |
|---|---|
| `contact` | Contact details of repositories and authority records |
| `record` | The geolocation of an archival description |
| `research` | Points on researchers' maps |
| `nmmz` | NMMZ archaeological sites (when the NMMZ module is installed) |
| `iptc` | GPS position in image metadata |

: GIS coordinate sources

A source whose tables are not installed is skipped.

---

## How to use

All three addresses need an administrator login.

### Bounding-box search

Give the rectangle as `lat_min`, `lat_max`, `lng_min` and `lng_max`, for example
`/admin/gis/bbox?lat_min=-26&lat_max=-25&lng_min=28&lng_max=29`. Without
`lat_min` and `lat_max` the answer is an error with status 400.

The answer holds `count`, the `bbox` you asked for, and `results`. Each result
has its `source`, `latitude`, `longitude` and `title`, and, where there is one,
the `slug` of the record or authority record, its `object_id` or `actor_id`,
and the city, country code or site type.

### Radius search

Give the centre as `lat` and `lng` and the distance in kilometres as `radius`
(default 50, at most 20,000), for example
`/admin/gis/radius?lat=-25.7&lng=28.2&radius=10`. Each result also carries
`distance_km`.

### GeoJSON

`/admin/gis/geojson` returns a FeatureCollection. Each feature is a point with
`[longitude, latitude]` coordinates and the properties `title`, `source`, and
where there is one `slug`, `object_id` or `actor_id`. It drops straight into any
tool that reads GeoJSON.

### Choosing sources and result counts

All three take `sources`, a comma-separated list of source codes, for example
`sources=record,nmmz`. Left out, every installed source is searched. `limit`
sets how many places come back: bounding box and radius default to 200 (at
most 1,000), GeoJSON to 1,000 (at most 5,000).

---

## Configuration

There are no module settings. A place is found only when it has both a latitude
and a longitude.

---

## References

- Source package: `packages/ahg-gis/`
- GitHub issue: [GH #577](https://github.com/ArchiveHeritageGroup/heratio/issues/577)
