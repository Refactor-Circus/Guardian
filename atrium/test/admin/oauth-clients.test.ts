import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import Page from '../../src/pages/oauth-clients/index.vue'
import { expectAccessible, settle } from '@refactor-circus/atrium/testing'
import { mockPackageApi, reply, resetPackageApis, type PackageRoutes } from '@refactor-circus/atrium/testing'
import { confirmWith, guardianCalls, guardianScreensApi, mountGuardianPage, resetGuardianPages } from '../support'
import { legacyClient, profiledClient } from './support'
import { clearAtriumData, mockAtriumApi, useRouter } from '@refactor-circus/atrium/testing'
import { tableRow } from '@refactor-circus/atrium/testing'

/*
 * `guardian.oauth-clients`: every OAuth client with its profile's scopes,
 * an "Unprofiled" badge for a client Guardian never registered, and a
 * revoke after a confirmation.
 */

const { api } = vi.hoisted(() => ({ api: vi.fn() }))

mockAtriumApi(api)

function routes(overrides: PackageRoutes<'guardian'> = {}): PackageRoutes<'guardian'> {
  return {
    'GET /oauth/clients': { data: [profiledClient, legacyClient] },
    'DELETE /oauth/clients/{client}': reply(204),
    ...overrides
  }
}

describe('guardian.oauth-clients', () => {
  beforeEach(() => {
    clearAtriumData()
    api.mockReset()
    api.mockImplementation(guardianScreensApi)
  })

  afterEach(async () => {
    resetGuardianPages()
    resetPackageApis()
    vi.restoreAllMocks()
    await useRouter().replace('/')
  })

  it('lists the clients with their scopes, and flags an unprofiled one', async () => {
    mockPackageApi('guardian', routes())

    const wrapper = await mountGuardianPage(Page, '/guardian/oauth-clients')

    expect(guardianCalls('GET', '/oauth/clients')).toHaveLength(1)
    expect(tableRow(wrapper, 'guardian-oauth-client-client-1').text()).toContain('mcp:use')
    expect(tableRow(wrapper, 'guardian-oauth-client-client-1').text()).toContain('Registered itself')
    expect(wrapper.find('[data-testid="guardian-oauth-client-unprofiled-client-1"]').exists()).toBe(false)
    expect(wrapper.find('[data-testid="guardian-oauth-client-unprofiled-client-2"]').text()).toBe('Unprofiled')

    await expectAccessible(wrapper)
  })

  it('revokes a client only once confirmed, then reloads', async () => {
    mockPackageApi('guardian', routes())
    const wrapper = await mountGuardianPage(Page, '/guardian/oauth-clients')

    confirmWith(false)
    await wrapper.find('[data-testid="guardian-oauth-client-revoke-client-1"]').trigger('click')
    await settle()
    expect(guardianCalls('DELETE', '/oauth/clients/{client}')).toHaveLength(0)

    const confirm = confirmWith(true)
    await wrapper.find('[data-testid="guardian-oauth-client-revoke-client-1"]').trigger('click')
    await settle()

    expect(confirm.mock.calls[0]?.[0]).toContain('Claude')
    expect(guardianCalls('DELETE', '/oauth/clients/{client}')[0]?.path).toBe('/oauth/clients/client-1')
    expect(guardianCalls('GET', '/oauth/clients')).toHaveLength(2)

    await expectAccessible(wrapper)
  })

  it('shows a revoked client as revoked, with no revoke button', async () => {
    mockPackageApi('guardian', routes({ 'GET /oauth/clients': { data: [{ ...profiledClient, revoked: true }] } }))

    const wrapper = await mountGuardianPage(Page, '/guardian/oauth-clients')

    expect(wrapper.find('[data-testid="guardian-oauth-client-revoked-client-1"]').exists()).toBe(true)
    expect(wrapper.find('[data-testid="guardian-oauth-client-revoke-client-1"]').exists()).toBe(false)

    await expectAccessible(wrapper)
  })
})
