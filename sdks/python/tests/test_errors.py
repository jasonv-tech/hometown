# SPDX-FileCopyrightText: 2026 Hometown Workforce, LLC
# SPDX-License-Identifier: FSL-1.1-MIT
from __future__ import annotations

import json
from pathlib import Path
from typing import TypedDict

import pytest

from hometown_estimator import ERRORS_BY_CODE, HometownError
from tests.fake_send import FakeSend, client, problem


class CatalogEntry(TypedDict):
    code: str
    status: int
    title: str


CATALOG: list[CatalogEntry] = json.loads((Path(__file__).parent / "fixtures/error-catalog.json").read_text())["errors"]


def error_for(status: int, body: object, headers: dict[str, str] | None = None) -> HometownError:
    fake = FakeSend().answer(status, body, headers)
    with pytest.raises(HometownError) as raised:
        client(fake, max_retries=0).balance.retrieve()
    return raised.value


@pytest.mark.parametrize("entry", CATALOG, ids=lambda entry: entry["code"])
def test_each_code_raises_its_own_class_with_the_request_id(entry: CatalogEntry) -> None:
    code, status = entry["code"], entry["status"]
    error = error_for(status, problem(code, status, param="input.text"))

    assert type(error) is ERRORS_BY_CODE[code]
    assert type(error).__name__ == "".join(part.title() for part in code.split("_")) + "Error"
    assert (error.code, error.status, error.request_id, error.param) == (code, status, "req_01JA0EXAMPLE", "input.text")
    assert str(error) == f"Title: Detail of {code}."


def test_the_classes_match_the_catalog() -> None:
    assert sorted(ERRORS_BY_CODE) == sorted(entry["code"] for entry in CATALOG)


def test_an_unknown_code_is_a_plain_hometown_error() -> None:
    error = error_for(418, problem("brand_new_code", 418))
    assert type(error) is HometownError
    assert error.code == "brand_new_code"


def test_a_body_that_is_not_a_problem_takes_the_request_id_from_the_header() -> None:
    error = error_for(502, "<html>Bad gateway</html>", {"X-Request-Id": "req_from_header"})
    assert (error.code, error.title, error.request_id) == (None, "HTTP 502", "req_from_header")


def test_validation_failed_lists_the_fields() -> None:
    errors = [{"param": "input.text", "code": "required", "detail": "Send input.text."}]
    error = error_for(422, problem("validation_failed", 422, errors=errors))
    assert list(error.errors) == errors
