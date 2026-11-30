# SPDX-FileCopyrightText: 2026 Hometown Workforce, LLC
# SPDX-License-Identifier: FSL-1.1-MIT
from __future__ import annotations

import json
from pathlib import Path
from typing import Literal, TypedDict
from urllib.parse import urlsplit

import pytest

from tests.fake_send import FakeSend, client


class ContractOperation(TypedDict):
    resource_snake: str
    method_snake: str
    http: str
    path: str
    path_params: list[str]
    body: Literal["none", "optional", "required"]
    idempotent: bool
    answers: Literal["nothing", "object"]


OPERATIONS: list[ContractOperation] = json.loads((Path(__file__).parent / "fixtures/operations.json").read_text())[
    "operations"
]


@pytest.mark.parametrize("operation", OPERATIONS, ids=lambda op: f"{op['resource_snake']}.{op['method_snake']}")
def test_every_operation_sends_its_method_path_and_body(operation: ContractOperation) -> None:
    fake = FakeSend().answer(
        204 if operation["answers"] == "nothing" else 200, None if operation["answers"] == "nothing" else {}
    )
    method = getattr(getattr(client(fake), operation["resource_snake"]), operation["method_snake"])
    args: list[object] = [f"{name}-1" for name in operation["path_params"]]
    if operation["body"] != "none":
        args.append({"probe": True})

    method(*args)

    path = operation["path"]
    for name in operation["path_params"]:
        path = path.replace("{" + name + "}", f"{name}-1")
    sent = fake.sent[0]
    assert sent.method == operation["http"]
    assert urlsplit(sent.url).path == f"/v1{path}"
    assert fake.body(0) == (None if operation["body"] == "none" else {"probe": True})
    assert ("Idempotency-Key" in sent.headers) is operation["idempotent"]


def test_an_optional_body_left_out_sends_none() -> None:
    optional = next(op for op in OPERATIONS if op["body"] == "optional")
    fake = FakeSend().answer(202, {})
    getattr(getattr(client(fake), optional["resource_snake"]), optional["method_snake"])(
        *[f"{name}-1" for name in optional["path_params"]]
    )
    assert fake.sent[0].body is None
    assert "Content-Type" not in fake.sent[0].headers
