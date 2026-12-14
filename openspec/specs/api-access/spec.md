# API access Specification

## Purpose

Who may call the API, and from which web pages a browser may call it.

## Requirements

### Requirement: ACCESS-R1 — Calls require a signed-in user
Source: #36, PR #38, #65, PR #68, #69

The system SHALL answer an API call only for a user signed in with a valid identity
token, except the calls that read the public API description.

#### Scenario: call without a token
- **GIVEN** no identity token
- **WHEN** a client lists its chats
- **THEN** the call is refused as unauthenticated

#### Scenario: reading the API description
- **GIVEN** no identity token
- **WHEN** a client reads the API description
- **THEN** the description is returned

### Requirement: ACCESS-R2 — Browsers may call the API from allowed origins
Source: #69

The system SHALL let a web page served from an allowed origin call every API endpoint
from the browser, with the user's identity token and a JSON body, to read, create, update
and delete. WHEN a browser asks, before such a call, whether it may send it, the system
SHALL grant it without requiring a signed-in user; the call itself still obeys
ACCESS-R1. The allowed origins SHALL be set per deployment, without changing the code.

#### Scenario: permission asked from the local web client
- **GIVEN** the development deployment allows the local web client's origin
- **WHEN** a browser on that origin asks to send a call with an identity token and a JSON body
- **THEN** permission is granted, though no user is signed in

#### Scenario: call from the local web client
- **GIVEN** the development deployment allows the local web client's origin
- **WHEN** a page on that origin calls the API with a valid identity token
- **THEN** the browser lets the page read the answer

#### Scenario: refused call from the local web client
- **GIVEN** the development deployment allows the local web client's origin
- **WHEN** a page on that origin calls the API without an identity token
- **THEN** the browser lets the page read the refusal, so it can send the user to sign in

### Requirement: ACCESS-R3 — Other origins are not allowed
Source: #69

IF a web page served from an origin outside the allowed ones calls the API, THEN the
system SHALL NOT grant the browser permission to send the call nor to read its answer.

#### Scenario: permission asked from an unknown origin
- **GIVEN** an origin the deployment does not allow
- **WHEN** a browser on that origin asks to send a call with an identity token
- **THEN** permission is not granted

### Requirement: ACCESS-R4 — An invalid token is refused with its reason
Source: #86, PR #87

IF a call carries an identity token that is not valid, because it is expired, badly
signed, or issued by or for someone else, THEN the system SHALL refuse it as
unauthenticated, and SHALL say, in the body and in the challenge of the answer, that the
token is invalid, with the description of the failure.

#### Scenario: expired token
- **GIVEN** an identity token that has expired
- **WHEN** a client lists its chats with it
- **THEN** the call is refused as unauthenticated
- **AND** the answer says the token is invalid
