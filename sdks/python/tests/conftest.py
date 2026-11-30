# SPDX-FileCopyrightText: 2026 Hometown Workforce, LLC
# SPDX-License-Identifier: FSL-1.1-MIT
from __future__ import annotations

import pytest


@pytest.fixture(autouse=True)
def slept(monkeypatch: pytest.MonkeyPatch, request: pytest.FixtureRequest) -> list[float]:
    """Record the client's waits between retries instead of sleeping; the contract suite waits for real."""
    waits: list[float] = []
    if "contract" not in request.keywords:
        monkeypatch.setattr("hometown_estimator._client.default_sleep", waits.append)
    return waits
