import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import Page from '../../src/pages/approvals/index.vue'
import { mockPackageApi, resetPackageApis, settle, type PackageRoutes } from '@refactor-circus/atrium/testing'
import { guardianCalls, guardianScreensApi, mountGuardianPage, page, resetGuardianPages } from '../support'
import { bypassedApproval, pendingApproval } from './support'
import { chooseOption, clearAtriumData, mockAtriumApi, tableRow, useRouter } from '@refactor-circus/atrium/testing'

/*
 * `guardian.approvals`: every holder's action approvals, read-only,
 * filtered by status.
 */

const { api } = vi.hoisted(() => ({ api: vi.fn() }))

mockAtriumApi(api)

function routes(overrides: PackageRoutes<'guardian'> = {}): PackageRoutes<'guardian'> {
  return {
    'GET /approvals': page([pendingApproval, bypassedApproval]) as never,
    ...overrides
  }
}

describe('guardian.approvals', () => {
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

  it('lists approvals with what was approved, how and how it ended', async () => {
    mockPackageApi('guardian', routes())

    const wrapper = await mountGuardianPage(Page, '/guardian/approvals')

    expect(guardianCalls('GET', '/approvals')[0]?.query).toEqual({ per_page: '25' })
    expect(tableRow(wrapper, 'guardian-approval-apr-1').text()).toContain('Change payout account')
    expect(tableRow(wrapper, 'guardian-approval-apr-1').text()).toContain('Account: ••••5555 · Amount: 250.00')
    expect(tableRow(wrapper, 'guardian-approval-apr-1').text()).toContain('a***@example.com')
    expect(wrapper.find('[data-testid="guardian-approval-status-apr-2"]').text()).toBe('Bypassed')
    expect(tableRow(wrapper, 'guardian-approval-apr-2').text()).toContain('asked by 1')
  })

  it('filters by status', async () => {
    mockPackageApi('guardian', routes())

    const wrapper = await mountGuardianPage(Page, '/guardian/approvals')
    await chooseOption(wrapper, 'guardian-approvals-status', 'pending')
    await settle()

    expect(guardianCalls('GET', '/approvals').at(-1)?.query).toEqual({ per_page: '25', status: 'pending' })
  })
})
