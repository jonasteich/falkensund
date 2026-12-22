import { typo3 } from './cms.ts'

export default function globalSetup(): void {
  if (process.env.SKIP_SEED === '1') return
  typo3('fs:demo:seed', '--reset')
  typo3('fs:search:index', '--rebuild')
}
