// SPDX-License-Identifier: MIT
pragma solidity ^0.8.20;

/*
=========================================================
  SIMPLE FULL PROJECT CONTRACT (LEARNING PURPOSE)
  - Token System
  - Ownership
  - Staking
  - Voting
=========================================================
*/

contract BagdTokenSystem {

    // =========================
    // OWNER SYSTEM
    // =========================

    address public owner;

    constructor() {
        owner = msg.sender;
    }

    modifier onlyOwner() {
        require(msg.sender == owner, "Not owner");
        _;
    }

    // =========================
    // TOKEN SYSTEM
    // =========================

    string public name = "BAGD Token";
    string public symbol = "BAGD";
    uint8 public decimals = 18;
    uint256 public totalSupply;

    mapping(address => uint256) public balanceOf;
    mapping(address => mapping(address => uint256)) public allowance;

    event Transfer(address indexed from, address indexed to, uint256 value);
    event Approval(address indexed owner, address indexed spender, uint256 value);

    function _mint(address to, uint256 amount) internal {
        totalSupply += amount;
        balanceOf[to] += amount;
        emit Transfer(address(0), to, amount);
    }

    function mint(address to, uint256 amount) external onlyOwner {
        _mint(to, amount);
    }

    function transfer(address to, uint256 amount) external returns (bool) {
        require(balanceOf[msg.sender] >= amount, "Low balance");

        balanceOf[msg.sender] -= amount;
        balanceOf[to] += amount;

        emit Transfer(msg.sender, to, amount);
        return true;
    }

    function approve(address spender, uint256 amount) external returns (bool) {
        allowance[msg.sender][spender] = amount;

        emit Approval(msg.sender, spender, amount);
        return true;
    }

    function transferFrom(address from, address to, uint256 amount) external returns (bool) {
        require(balanceOf[from] >= amount, "Low balance");
        require(allowance[from][msg.sender] >= amount, "Not allowed");

        allowance[from][msg.sender] -= amount;
        balanceOf[from] -= amount;
        balanceOf[to] += amount;

        emit Transfer(from, to, amount);
        return true;
    }

    // =========================
    // STAKING SYSTEM
    // =========================

    struct Stake {
        uint256 amount;
        uint256 time;
    }

    mapping(address => Stake) public stakes;

    uint256 public rewardRate = 10; // 10% reward

    event Staked(address indexed user, uint256 amount);
    event Unstaked(address indexed user, uint256 amount, uint256 reward);

    function stake(uint256 amount) external {
        require(balanceOf[msg.sender] >= amount, "Not enough tokens");
        require(amount > 0, "Zero stake");

        balanceOf[msg.sender] -= amount;

        stakes[msg.sender].amount += amount;
        stakes[msg.sender].time = block.timestamp;

        emit Staked(msg.sender, amount);
    }

    function unstake() external {
        Stake memory userStake = stakes[msg.sender];
        require(userStake.amount > 0, "No stake");

        uint256 stakedTime = block.timestamp - userStake.time;
        uint256 reward = (userStake.amount * rewardRate * stakedTime) / 100 / 365 days;

        uint256 totalReturn = userStake.amount + reward;

        balanceOf[msg.sender] += totalReturn;

        emit Unstaked(msg.sender, userStake.amount, reward);

        stakes[msg.sender].amount = 0;
        stakes[msg.sender].time = 0;
    }

  

    struct Proposal {
        string title;
        uint256 votes;
        bool active;
    }

    Proposal[] public proposals;

    mapping(uint256 => mapping(address => bool)) public voted;

    event ProposalCreated(uint256 id, string title);
    event Voted(address indexed voter, uint256 proposalId);

    function createProposal(string memory title) external onlyOwner {
        proposals.push(Proposal(title, 0, true));

        emit ProposalCreated(proposals.length - 1, title);
    }

    function vote(uint256 proposalId) external {
        require(proposalId < proposals.length, "Invalid proposal");
        require(proposals[proposalId].active, "Not active");
        require(!voted[proposalId][msg.sender], "Already voted");

        proposals[proposalId].votes += 1;
        voted[proposalId][msg.sender] = true;

        emit Voted(msg.sender, proposalId);
    }

    function closeProposal(uint256 proposalId) external onlyOwner {
        require(proposalId < proposals.length, "Invalid proposal");
        proposals[proposalId].active = false;
    }

    function getProposal(uint256 id)
        external
        view
        returns (string memory, uint256, bool)
    {
        Proposal memory p = proposals[id];
        return (p.title, p.votes, p.active);
    }

    // =========================
    // ADMIN FUNCTIONS
    // =========================

    function burn(uint256 amount) external {
        require(balanceOf[msg.sender] >= amount, "Not enough balance");

        balanceOf[msg.sender] -= amount;
        totalSupply -= amount;
    }

    function changeOwner(address newOwner) external onlyOwner {
        require(newOwner != address(0), "Zero address");
        owner = newOwner;
    }

    function setRewardRate(uint256 newRate) external onlyOwner {
        rewardRate = newRate;
    }

    // =========================
    // VIEW FUNCTIONS
    // =========================

    function getBalance(address user) external view returns (uint256) {
        return balanceOf[user];
    }

    function getStake(address user) external view returns (uint256, uint256) {
        Stake memory s = stakes[user];
        return (s.amount, s.time);
    }

    function proposalsCount() external view returns (uint256) {
        return proposals.length;
    }

    

    receive() external payable {}

    fallback() external payable {}
}