# API Client Compatibility: Provider-Aware Cart

## Purpose

The same service can be assigned to multiple providers. A cart line must retain
the provider the customer selected so availability checks, checkout totals, and
the resulting booking all use that provider rather than the service owner.

## `manage_cart`

`POST /api/v1/manage_cart` accepts the existing `service_id` and `qty` fields,
plus:

| Field | Required for multi-provider selection | Meaning |
| --- | --- | --- |
| `provider_id` | Yes | Numeric ID of the provider selected by the customer. |

The backend validates that the provider is approved and assigned to the
requested service. Provider slugs are not accepted as a substitute for this
field. If `provider_id` is omitted, legacy clients use the service owner when
that provider remains assigned; if the owner is no longer assigned and exactly
one provider is assigned, that provider is selected if approved. An omitted or
unassigned provider cannot express a customer's choice among multiple
providers.

Cart responses include the selected `provider_id` at the cart summary and cart
item level. Existing `partner_id` fields in service details represent the
selected provider for cart and booking flows.

Provider-filtered `get_services` responses include a numeric `provider_id`
resolved from the supplied provider ID or slug. Clients should send this
resolved ID to `manage_cart`, not the slug.

## Client rollout

- **Web customer frontend:** send the numeric provider ID on add and quantity
  updates, and preserve the ID returned with cart items.
- **Customer Flutter app:** send `provider_id` from provider/service detail
  screens and search results, including after confirming a cart replacement.
  In provider-list results use `partner_id` (the provider user ID), not the
  provider-row `id`. Update this API call before offering shared services from
  multiple providers.
- **Provider app:** no change is required; it does not call the customer
  `manage_cart` route.
- **Older customer app versions:** requests without `provider_id` remain
  backward compatible but select the service owner by default where possible.
  They cannot reliably book a shared service with a non-owner provider.

The provider assignment is validated by the backend on every cart write, and
the selected provider is revalidated when the booking is created. Existing cart
rows are backfilled to their service owner by the migration; a previous
non-owner selection cannot be inferred from old cart data.
