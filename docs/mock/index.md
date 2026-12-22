---
title: Wireframes
---

# Wireframes

One page per state, and one per empty or failed view, with sample data. Each part is labelled with its ALPS id.

{% assign pages = site.static_files | where_exp: "file", "file.path contains '/mock/html/'" | sort: "name" %}
{% for file in pages %}- [{{ file.basename }}](html/{{ file.name }})
{% endfor %}
