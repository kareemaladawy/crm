export type DealOutcome = 'open' | 'won' | 'lost'

export interface Deal {
  id: number
  name: string
  value: number
  currency: string
  expected_close_date: string
  pipeline_id: number
  stage_id: number
  outcome: DealOutcome
  owner_id: number
  contact_ids: number[]
  created_at: string
  updated_at: string
}

export interface StageTransition {
  id: number
  from_stage_id: number | null
  to_stage_id: number
  acting_user_id: number
  transitioned_at: string
}

export interface DealDetail extends Deal {
  stage_transitions: StageTransition[]
}

export interface DealInput {
  name: string
  value: number
  currency: string
  expected_close_date: string
  pipeline_id: number
  stage_id: number
  owner_id?: number
  contact_ids: number[]
}

export interface PageMeta {
  current_page: number
  total: number
  per_page: number
}
