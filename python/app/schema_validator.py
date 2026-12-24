"""A small JSON Schema (2020-12) validator.

It covers the keywords used by var/json_validate and var/json_schema:
type, required, properties, minLength, maxLength, pattern, anyOf, enum,
format (date), minimum, maxItems, items.
"""
import datetime
import re

_DATE_RE = re.compile(r"^[0-9]{4}-[0-9]{2}-[0-9]{2}$")


def is_date(value):
    if not isinstance(value, str) or not _DATE_RE.match(value):
        return False
    try:
        datetime.date.fromisoformat(value)
    except ValueError:
        return False
    return True


def _type_ok(value, name):
    if name == "null":
        return value is None
    if name == "string":
        return isinstance(value, str)
    if name == "boolean":
        return isinstance(value, bool)
    if name == "integer":
        return isinstance(value, int) and not isinstance(value, bool)
    if name == "number":
        return isinstance(value, (int, float)) and not isinstance(value, bool)
    if name == "object":
        return isinstance(value, dict)
    if name == "array":
        return isinstance(value, list)
    raise ValueError(f"unsupported type {name}")


def errors(schema, value, path="$"):
    """Return a list of error strings (empty when valid)."""
    out = []
    if "type" in schema:
        types = schema["type"] if isinstance(schema["type"], list) else [schema["type"]]
        if not any(_type_ok(value, t) for t in types):
            return [f"{path}: type"]
    if "enum" in schema and value not in schema["enum"]:
        out.append(f"{path}: enum")
    if "anyOf" in schema:
        if not any(not errors(s, value, path) for s in schema["anyOf"]):
            out.append(f"{path}: anyOf")
    if isinstance(value, str):
        if "minLength" in schema and len(value) < schema["minLength"]:
            out.append(f"{path}: minLength")
        if "maxLength" in schema and len(value) > schema["maxLength"]:
            out.append(f"{path}: maxLength")
        if "pattern" in schema and not re.search(schema["pattern"], value):
            out.append(f"{path}: pattern")
        if schema.get("format") == "date" and not is_date(value):
            out.append(f"{path}: format")
    if isinstance(value, (int, float)) and not isinstance(value, bool):
        if "minimum" in schema and value < schema["minimum"]:
            out.append(f"{path}: minimum")
    if isinstance(value, dict):
        for key in schema.get("required", []):
            if key not in value:
                out.append(f"{path}.{key}: required")
        for key, sub in schema.get("properties", {}).items():
            if key in value:
                out.extend(errors(sub, value[key], f"{path}.{key}"))
    if isinstance(value, list):
        if "maxItems" in schema and len(value) > schema["maxItems"]:
            out.append(f"{path}: maxItems")
        if "items" in schema:
            for i, item in enumerate(value):
                out.extend(errors(schema["items"], item, f"{path}[{i}]"))
    return out
