import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import Page from '../../src/pages/approvals/index.vue'
import { expectAccessible, mockPackageApi, resetPackageApis, settle, type PackageRoutes } from '@refactor-circus/atrium/testing'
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

    await expectAccessible(wrapper)
  })

  it('filters by status', async () => {
    mockPackageApi('guardian', routes())

    const wrapper = await mountGuardianPage(Page, '/guardian/approvals')
    await chooseOption(wrapper, 'guardian-approvals-status', 'pending')
    await settle()

    expect(guardianCalls('GET', '/approvals').at(-1)?.query).toEqual({ per_page: '25', status: 'pending' })

    await expectAccessible(wrapper)
  })

  describe('accessibility (WCAG 2.2 AA)', () => {
    it('names the page with one level-one heading (1.3.1, 2.4.6)', async () => {
      mockPackageApi('guardian', routes())

      const wrapper = await mountGuardianPage(Page, '/guardian/approvals')
      const headings = wrapper.findAll('h1')

      expect(headings).toHaveLength(1)
      expect(headings[0]?.text()).toBe('Action approvals')

      await expectAccessible(wrapper)
    })

    it('labels the status filter, a native button the keyboard reaches, with its visible label (1.3.1, 2.1.1, 2.5.3, 4.1.2)', async () => {
      mockPackageApi('guardian', routes())

      const wrapper = await mountGuardianPage(Page, '/guardian/approvals')
      const filter = wrapper.find('[data-testid="guardian-approvals-status"]')
      const id = filter.attributes('id')

      expect(filter.element.tagName).toBe('BUTTON')
      expect(filter.attributes('role')).toBe('combobox')
      expect(filter.attributes('tabindex')).not.toBe('-1')
      expect(filter.attributes('aria-expanded')).toBe('false')
      expect(id).toBeTruthy()
      expect(wrapper.find(`label[for="${id}"]`).text()).toBe('Status')

      await expectAccessible(wrapper)
    })

    it('gives the table a column header for every cell, scoped to its column (1.3.1)', async () => {
      mockPackageApi('guardian', routes())

      const wrapper = await mountGuardianPage(Page, '/guardian/approvals')
      const table = wrapper.find('[data-testid="guardian-approvals-table"] table')
      const headers = table.findAll('thead th')

      expect(headers.map(header => header.text())).toEqual(['Action', 'Holder', 'Method', 'Status', 'Asked'])
      expect(headers.every(header => header.attributes('scope') === 'col')).toBe(true)

      for (const row of table.findAll('tbody tr').filter(row => row.findAll('td').length > 0)) {
        expect(row.findAll('td')).toHaveLength(headers.length)
      }

      await expectAccessible(wrapper)
    })

    it('says each status in words, not by colour alone (1.4.1)', async () => {
      mockPackageApi('guardian', routes())

      const wrapper = await mountGuardianPage(Page, '/guardian/approvals')

      expect(wrapper.find('[data-testid="guardian-approval-status-apr-1"]').text()).toBe('Pending')
      expect(wrapper.find('[data-testid="guardian-approval-status-apr-2"]').text()).toBe('Bypassed')

      await expectAccessible(wrapper)
    })

    it('hides decorative icons from assistive technology (1.1.1)', async () => {
      mockPackageApi('guardian', routes())

      const wrapper = await mountGuardianPage(Page, '/guardian/approvals')

      expect(wrapper.findAll('svg').every(icon => icon.attributes('aria-hidden') === 'true')).toBe(true)

      await expectAccessible(wrapper)
    })

    it('says in text when there is nothing to list (1.3.1, 4.1.3)', async () => {
      mockPackageApi('guardian', routes({ 'GET /approvals': page([]) as never }))

      const wrapper = await mountGuardianPage(Page, '/guardian/approvals')

      expect(wrapper.find('[data-testid="guardian-approvals-empty"]').text()).toContain('No approvals found.')

      await expectAccessible(wrapper)
    })
  })
})
