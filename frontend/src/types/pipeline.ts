export interface Stage {
  id: number
  name: string
  sort_order: number
}

export interface Pipeline {
  id: number
  name: string
  stages: Stage[]
}

export interface BoardDeal {
  id: number
  name: string
  value: number
  currency: string
  owner_id: number
}

export interface BoardStageEntry {
  stage: Stage
  deal_count: number
  total_value: number
  deals: BoardDeal[]
}

export interface PipelineBoard {
  pipeline_id: number
  stages: BoardStageEntry[]
}
